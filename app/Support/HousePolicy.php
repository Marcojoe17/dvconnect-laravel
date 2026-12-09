<?php
namespace App\Support;
class HousePolicy {
 public const DEPOSIT = 'Downpayment includes one month security/maintenance deposit and one month rent advance.';
 public const ADVANCE = 'The rent advance may be applied only to the tenant’s confirmed last rental month. If it covers that month’s rent in full, only consumed water and electricity remain payable.';
 public const VISITORS = 'No visitors are allowed inside the units.';
 public const KEYS = 'Unit and gate keys are provided by the owner.';
 public static function monthlyRent(\App\Models\Room $room):int{return (int)$room->price*100;}
 public static function downpayment(\App\Models\Room $room):int{return self::monthlyRent($room)*2;}
}
