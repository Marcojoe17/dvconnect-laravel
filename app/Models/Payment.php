<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Payment extends Model
{
    public const METHODS = ['Cash', 'GCash'];
    protected $fillable = ['bill_id', 'amount_cents', 'method', 'reference_number', 'paid_on', 'proof_path', 'note', 'status', 'pending_bill_id'];
    protected $casts = ['paid_on' => 'date', 'amount_cents' => 'integer'];

    public function bill(): BelongsTo { return $this->belongsTo(Bill::class); }

    // Cash receipts on a combined invoice settle net rent first, then utilities.
    // Advance deductions are credits, never a second cash receipt.
    public function collectionParts(): array
    {
        if ($this->status !== 'confirmed') return [];
        $bill = $this->bill;
        if ($bill->type !== 'combined') {
            $kind = match ($bill->type) { 'water', 'electricity', 'utilities' => 'utilities', 'rent_advance', 'rent' => 'rent', 'deposit' => 'deposit', default => 'other' };
            return [$kind => $this->amount_cents];
        }
        $prior = (int) $bill->payments->where('status', 'confirmed')->filter(fn ($p) => $p->id < $this->id)->sum('amount_cents');
        $netRent = max(0, (int) $bill->rental_cents - (int) $bill->advance_cents);
        $rent = min($netRent, $prior + $this->amount_cents) - min($netRent, $prior);
        return array_filter(['rent' => $rent, 'utilities' => $this->amount_cents - $rent], fn ($amount) => $amount > 0);
    }

    // Shared by the admin verification screen and trusted console operations.
    public function review(bool $confirmed): void
    {
        DB::transaction(function () use ($confirmed) {
            $bill = Bill::whereKey($this->bill_id)->lockForUpdate()->firstOrFail();
            $payment = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'This payment has already been reviewed.']);
            }
            if ($confirmed && $payment->amount_cents > $bill->balance_cents) {
                throw ValidationException::withMessages(['payment' => 'Payment exceeds the remaining balance.']);
            }
            $payment->update(['status' => $confirmed ? 'confirmed' : 'rejected', 'pending_bill_id' => null]);
            TenantNotification::create([
                'user_id' => $bill->tenancy->user_id,
                'title' => $confirmed ? 'Payment Confirmed' : 'Payment Needs Attention',
                'body' => $bill->title.($confirmed ? ': your payment has been confirmed.' : ': your payment was rejected. Contact the owner for details.'),
            ]);
        });
        $this->refresh();
    }
}
