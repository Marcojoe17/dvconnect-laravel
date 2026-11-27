<?php
namespace App\Support;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use Carbon\Carbon;

class AdminReports
{
    public static function annual(int $year): array
    {
        $bills = Bill::with('payments', 'tenancy.user', 'tenancy.room')->whereYear('period', $year)->get();
        $payments = Payment::where('status', 'confirmed')->whereYear('paid_on', $year)->get();
        $expenses = Expense::whereYear('incurred_on', $year)->get();
        $rows = collect(range(1, 12))->map(function ($month) use ($year, $bills, $payments, $expenses) {
            $monthBills = $bills->filter(fn ($b) => $b->type === 'rent' && $b->period->month === $month);
            $costs = $expenses->filter(fn ($e) => $e->incurred_on->month === $month);
            $totalDue = (int) $monthBills->sum('amount_cents');
            $collected = (int) $monthBills->sum(fn ($b) => $b->paid_cents);
            return ['label' => Carbon::create($year, $month, 1)->format('M Y'), 'month' => $month,
                'due' => $totalDue, 'collected' => $collected, 'outstanding' => max(0, $totalDue - $collected),
                'rate' => $totalDue > 0 ? round(100 * $collected / $totalDue, 1) : 0,
                'income' => (int) $payments->filter(fn ($pay) => $pay->paid_on->month === $month)->sum('amount_cents'),
                'water' => (int) $costs->where('type', 'water')->sum('amount_cents') + $costs->where('type','utilities')->sum('water_cents'),
                'electricity' => (int) $costs->where('type', 'electricity')->sum('amount_cents') + $costs->where('type','utilities')->sum('electricity_cents'),
                'other' => (int) $costs->where('type', 'other')->sum('amount_cents'),
                'expenses' => (int) $costs->sum('amount_cents'),
            ];
        });
        return ['year' => $year, 'rows' => $rows, 'income' => (int) $payments->sum('amount_cents'),
            'expenses' => (int) $expenses->sum('amount_cents'), 'net' => (int) $payments->sum('amount_cents') - (int) $expenses->sum('amount_cents'),
            'rentDue' => (int) $rows->sum('due'), 'rentCollected' => (int) $rows->sum('collected'),
            'outstanding' => (int) $rows->sum('outstanding'), 'water' => (int) $rows->sum('water'),
            'electricity' => (int) $rows->sum('electricity'), 'other' => (int) $rows->sum('other'),
            'unpaid' => $bills->filter(fn ($b) => $b->balance_cents > 0)->sortBy('due_date'),
            'overdue' => $bills->filter(fn ($b) => $b->balance_cents > 0 && $b->due_date->isBefore(today()))->sortBy('due_date'),
        ];
    }

    public static function occupancy(): array
    {
        $rooms = Room::with(['tenancies' => fn ($q) => $q->active()->with('user')])->orderBy('name')->get();
        $occupied = $rooms->filter(fn ($room) => $room->tenancies->isNotEmpty())->count();
        return ['rooms' => $rooms, 'totalRooms' => $rooms->count(), 'occupiedRooms' => $occupied,
            'availableRooms' => $rooms->filter(fn ($room) => $room->is_available && $room->tenancies->isEmpty())->count(),
            'reservedUnits' => $rooms->filter(fn ($room) => $room->availability_status === 'reserved')->count(),
            'activeTenants' => Tenancy::active()->distinct()->count('user_id'),
            'occupancyRate' => $rooms->isEmpty() ? 0 : round(100 * $occupied / $rooms->count(), 1),
        ];
    }
}
