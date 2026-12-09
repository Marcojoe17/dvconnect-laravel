<?php
namespace App\Support;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Occupancy
{
    public static function assign(int $userId, int $roomId, string $moveIn, int $rentCents, ?int $applicationId = null, ?int $reservationId = null): Tenancy
    {
        return DB::transaction(function () use ($userId, $roomId, $moveIn, $rentCents, $applicationId, $reservationId) {
            $room = Room::whereKey($roomId)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            if ($user->is_admin) { throw ValidationException::withMessages(['user_id' => 'Choose a tenant account, not an administrator.']); }
            $open = Tenancy::whereNull('closed_at')->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $moveIn));
            if ((clone $open)->where('user_id', $userId)->exists()) {
                throw ValidationException::withMessages(['user_id' => 'This person already has an overlapping unit assignment. End it before assigning another unit.']);
            }
            if (UnitCapacity::remaining($room, $reservationId) < 1) {
                throw ValidationException::withMessages(['room_id' => 'This unit has no remaining capacity for this assignment.']);
            }
            if ($applicationId && Tenancy::where('rental_application_id', $applicationId)->exists()) {
                throw ValidationException::withMessages(['application_id' => 'Occupancy has already been recorded for this application.']);
            }
            $tenancy = Tenancy::create(['user_id' => $userId, 'room_id' => $roomId, 'move_in_date' => $moveIn,
                'monthly_rent_cents' => $rentCents, 'rental_application_id' => $applicationId]);
            $room->update(['status' => 'occupied']);
            TenantNotification::create(['user_id' => $userId, 'title' => 'Unit Assigned', 'body' => $room->name.': your unit assignment has been recorded.']);
            return $tenancy;
        }, 3);
    }

    public static function close(Tenancy $record): void
    {
        DB::transaction(function () use ($record) {
            $room = Room::whereKey($record->room_id)->lockForUpdate()->firstOrFail();
            $tenancy = Tenancy::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($tenancy->closed_at) { throw ValidationException::withMessages(['tenancy' => 'This occupancy has already ended.']); }
            $scheduled = $tenancy->move_in_date->isAfter(today());
            if (!$scheduled && $tenancy->bills()->where('advance_cents','>',0)->get()->contains(fn($bill)=>($bill->billing_details['final_month_advance']??false) && $bill->period->format('Y-m')!==today()->format('Y-m'))) {
                throw ValidationException::withMessages(['tenancy'=>'A final-month advance was applied to another billing month. Correct that bill with the owner before ending occupancy in a different month.']);
            }
            $tenancy->update(['end_date' => $scheduled ? null : today(), 'closed_at' => now()]);
            $hasOccupants = $room->tenancies()->whereNull('closed_at')->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))->exists();
            $room->update(['status' => $hasOccupants ? 'occupied' : 'available']);
            TenantNotification::create(['user_id' => $tenancy->user_id, 'title' => $scheduled ? 'Unit Assignment Cancelled' : 'Occupancy Ended', 'body' => $room->name.': your assignment has closed. Previous bills and payment history remain available.']);
        }, 3);
    }
}
