<?php
namespace App\Services;
use App\Models\{Reservation,RentAdvanceCredit};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class ReservationFunding {
 public static function grant(Reservation $reservation):void {
  if($reservation->rent_advance_cents===null || $reservation->security_deposit_cents===null)return;
  if($reservation->status!=='completed' || !$reservation->confirmed_at)return;
  if(!$reservation->reviewed_by)throw ValidationException::withMessages(['reservation'=>'An owner must confirm this downpayment before rent credit can be created.']);
  $members=$reservation->members()->orderBy('position')->get();$count=$members->count();
  if(!$count || $members->contains(fn($m)=>!$m->tenancy_id))return;
  $total=(int)$reservation->rent_advance_cents;
  foreach($members as $i=>$member){
   $amount=intdiv($total,$count)+($i<$total%$count?1:0);
   RentAdvanceCredit::firstOrCreate(['reservation_id'=>$reservation->id,'tenancy_id'=>$member->tenancy_id],
    ['payment_id'=>null,'request_key'=>(string)Str::uuid(),'amount_cents'=>$amount,'remaining_cents'=>$amount,'created_by'=>$reservation->reviewed_by]);
  }
 }
}
