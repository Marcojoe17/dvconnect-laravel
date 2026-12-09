<?php
namespace App\Services;

use App\Models\{Bill, Payment, RentAdvanceCredit, Room, Tenancy, TenantNotification, UnitUtilityCharge};
use App\Support\{BillingMath, Money};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CombinedBilling
{
    public static function availableAdvance(int $tenancyId): int
    {
        return (int) RentAdvanceCredit::where('tenancy_id', $tenancyId)->sum('remaining_cents');
    }

    public static function issue(array $data, int $adminId): Bill
    {
        return DB::transaction(function () use ($data, $adminId) {
            $initial = Tenancy::findOrFail($data['tenancy_id']);
            $room = Room::whereKey($initial->room_id)->lockForUpdate()->firstOrFail();
            $active = Tenancy::where('room_id', $room->id)->active()->orderBy('id')->lockForUpdate()->get();
            $tenancy = $active->firstWhere('id', (int) $data['tenancy_id']);
            if (!$tenancy) throw ValidationException::withMessages(['tenancy_id' => 'Choose a tenant with an active unit assignment.']);
            $period = $data['period'].'-01';
            if (Bill::where('tenancy_id', $tenancy->id)->whereDate('period', $period)
                ->whereIn('type', ['rent', 'combined', 'utilities', 'water', 'electricity'])->exists()) {
                throw ValidationException::withMessages(['period' => 'Rent or utilities already exist for this tenant and month. Open the existing bill; no duplicate bill was created.']);
            }
            $water = BillingMath::meter((string) $data['water_previous'], (string) $data['water_present'], (string) $data['water_rate'], 'water');
            $electricity = BillingMath::meter((string) $data['electricity_previous'], (string) $data['electricity_present'], (string) $data['electricity_rate'], 'electricity');
            $charge = UnitUtilityCharge::where('room_id', $room->id)->whereDate('period', $period)->lockForUpdate()->first();
            if ($charge) {
                $snapshot = $charge->billing_readings;
                if (!$snapshot) throw ValidationException::withMessages(['period' => 'Utilities were already issued using the earlier unit billing flow. Use those existing bills for this month.']);
                foreach (['water' => $water, 'electricity' => $electricity] as $name => $meter) {
                    foreach (['previous', 'present', 'rate'] as $field) {
                        $places = $field === 'rate' ? 4 : 3;
                        if (BillingMath::scaled($meter[$field], $places, $name.'_'.$field) !== BillingMath::scaled($snapshot[$name][$field], $places, $name.'_'.$field)) {
                            throw ValidationException::withMessages([$name.'_'.$field => 'This unit and month already have saved readings. Reuse those readings so every tenant receives the same calculation.']);
                        }
                    }
                }
            } else {
                $snapshot = ['water' => $water, 'electricity' => $electricity,
                    'shares' => BillingMath::shares($water['amount_cents'], $electricity['amount_cents'], $active->pluck('id')->all()),
                    'tenant_count' => $active->count(), 'recorded_at' => now()->toIso8601String()];
                $charge = UnitUtilityCharge::create(['room_id' => $room->id, 'period' => $period, 'due_date' => $data['due_date'],
                    'water_cents' => $water['amount_cents'], 'electricity_cents' => $electricity['amount_cents'],
                    'total_cents' => $water['amount_cents'] + $electricity['amount_cents'], 'tenant_count' => $active->count(),
                    'created_by' => $adminId, 'billing_readings' => $snapshot]);
            }
            $share = $snapshot['shares'][(string) $tenancy->id] ?? null;
            if (!$share) throw ValidationException::withMessages(['tenancy_id' => 'This tenant was not in the saved sharing roster for this unit and month. Existing shares were not changed.']);
            $rent = Money::cents((string) $data['monthly_rent']);
            $advance = Money::cents((string) $data['advance_deduction']);
            if($advance>0 && !FinalRentalMonth::eligible($tenancy,$data['period']))throw ValidationException::withMessages(['advance_deduction'=>'Rent advance can only be applied in the confirmed final rental month.']);
            $credits = RentAdvanceCredit::where('tenancy_id', $tenancy->id)->where('remaining_cents', '>', 0)->orderBy('id')->lockForUpdate()->get();
            if ($advance > $rent || $advance > $credits->sum('remaining_cents')) {
                throw ValidationException::withMessages(['advance_deduction' => 'Advance deduction cannot exceed the monthly rent or the recorded available rent advance.']);
            }
            $amount = $rent - $advance + $share['water_cents'] + $share['electricity_cents'];
            if ($amount > BillingMath::MAX_CENTS || $rent + $share['water_cents'] + $share['electricity_cents'] === 0) {
                throw ValidationException::withMessages(['monthly_rent' => 'Enter a valid rental or utility charge within the supported total.']);
            }
            $bill = $tenancy->bills()->create(['type' => 'combined', 'title' => 'Monthly Rent, Water & Electricity · '.$data['period'],
                'period' => $period, 'due_date' => $data['due_date'], 'amount_cents' => $amount,
                'rental_cents' => $rent, 'advance_cents' => $advance, 'water_cents' => $share['water_cents'],
                'electricity_cents' => $share['electricity_cents'], 'unit_utility_charge_id' => $charge->id,
                'monthly_key' => $tenancy->id.':'.$data['period'],
                'billing_details' => ['water' => $snapshot['water'], 'electricity' => $snapshot['electricity'],
                    'tenant_count' => $snapshot['tenant_count'], 'recorded_at' => $snapshot['recorded_at'],
                    'created_by' => $adminId, 'allocation' => 'rent_first']]);
            $remaining = $advance;
            foreach ($credits as $credit) {
                if (!$remaining) break;
                $used = min($remaining, $credit->remaining_cents);
                $credit->decrement('remaining_cents', $used);
                DB::table('rent_advance_uses')->insert(['rent_advance_credit_id' => $credit->id, 'bill_id' => $bill->id,
                    'amount_cents' => $used, 'created_at' => now(), 'updated_at' => now()]);
                $remaining -= $used;
            }
            TenantNotification::create(['user_id' => $tenancy->user_id, 'title' => 'Monthly Bill Issued',
                'body' => $bill->title.': ₱'.number_format($amount / 100, 2).' due '.$bill->due_date->format('M j, Y').'. Open Bills & Payments for the breakdown.']);
            return $bill;
        }, 3);
    }

    public static function recordAdvance(array $data, int $adminId): RentAdvanceCredit
    {
        return DB::transaction(function () use ($data, $adminId) {
            $initial = Tenancy::findOrFail($data['tenancy_id']);
            Room::whereKey($initial->room_id)->lockForUpdate()->firstOrFail();
            $tenancy = Tenancy::whereKey($initial->id)->active()->lockForUpdate()->first();
            if (!$tenancy) throw ValidationException::withMessages(['tenancy_id' => 'Choose an active tenancy.']);
            if (RentAdvanceCredit::where('request_key', $data['request_key'])->exists()) {
                throw ValidationException::withMessages(['amount' => 'This rent advance has already been recorded. No duplicate receipt was created.']);
            }
            $amount = Money::cents((string) $data['amount']);
            $bill = $tenancy->bills()->create(['type' => 'rent_advance', 'title' => 'Rent Advance Received',
                'period' => substr($data['received_on'], 0, 7).'-01', 'due_date' => $data['received_on'], 'amount_cents' => $amount]);
            $payment = $bill->payments()->create(['amount_cents' => $amount, 'method' => $data['method'],
                'paid_on' => $data['received_on'], 'note' => $data['note'], 'status' => 'confirmed', 'pending_bill_id' => null]);
            $credit = RentAdvanceCredit::create(['tenancy_id' => $tenancy->id, 'payment_id' => $payment->id,
                'request_key' => $data['request_key'], 'amount_cents' => $amount, 'remaining_cents' => $amount, 'created_by' => $adminId]);
            TenantNotification::create(['user_id' => $tenancy->user_id, 'title' => 'Rent Advance Recorded',
                'body' => 'The owner recorded ₱'.number_format($amount / 100, 2).' as rent advance received. It can be applied only to the confirmed final rental month.']);
            return $credit;
        }, 3);
    }
}
