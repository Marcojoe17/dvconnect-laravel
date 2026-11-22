<?php
namespace App\Support;
use App\Models\{Room,Reservation};
class UnitCapacity {
    // Call while holding the unit row lock for all assignment and confirmation writes.
    public static function remaining(Room $room, ?int $exceptReservation = null): int {
        $assigned = $room->tenancies()->whereNull('closed_at')->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date','>=',today()))->count();
        $held = Reservation::where('room_id',$room->id)->where('status','completed')->whereNull('tenancy_id')
            ->when($exceptReservation,fn($q) => $q->where('id','!=',$exceptReservation))->sum('occupant_count');
        return max(0, $room->capacity - $assigned - $held);
    }
}
