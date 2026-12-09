<?php
namespace App\Services;
use App\Models\{Bill,Room,Tenancy,TenantNotification};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class FinalRentalMonth {
 public static function eligible(Tenancy $tenancy,string $period):bool {
  return $tenancy->end_date && $tenancy->end_date->format('Y-m')===substr($period,0,7);
 }
 public static function schedule(Tenancy $original,string $date):void {
  DB::transaction(function()use($original,$date){
   Room::whereKey($original->room_id)->lockForUpdate()->firstOrFail();
   $tenancy=Tenancy::whereKey($original->id)->lockForUpdate()->firstOrFail();$end=Carbon::parse($date)->startOfDay();
   if($tenancy->closed_at || $end->lt(today()) || $end->lt($tenancy->move_in_date))throw ValidationException::withMessages(['end_date'=>'Choose a move-out date on or after today and the move-in date for an open assignment.']);
   $applied=Bill::where('tenancy_id',$tenancy->id)->where('advance_cents','>',0)->get()->filter(fn($b)=>$b->billing_details['final_month_advance']??false);
   if($applied->contains(fn($b)=>$b->period->format('Y-m')!==$end->format('Y-m')))throw ValidationException::withMessages(['end_date'=>'Rent advance has already been applied to the confirmed final month. That billing month cannot be changed.']);
   $tenancy->update(['end_date'=>$end->toDateString()]);
   TenantNotification::create(['user_id'=>$tenancy->user_id,'title'=>'Move-out Date Confirmed','body'=>$tenancy->room->name.': move-out is '.$end->format('M j, Y').'. Applicable rent advance can be used only for that final rental month.']);
  },3);
 }
}
