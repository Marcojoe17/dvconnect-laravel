<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Room,UnitUtilityCharge};
use App\Services\UnitBilling;
use App\Support\Money;
use Illuminate\Http\Request;
class UnitBillingController extends Controller {
 public function context(Request $r){
  $d=$r->validate(['room_id'=>['required','integer','exists:rooms,id'],'period'=>['required','date_format:Y-m'],'utility_from'=>['nullable','date_format:Y-m-d'],'utility_to'=>['nullable','date_format:Y-m-d']]);$room=Room::findOrFail($d['room_id']);
  $charge=UnitUtilityCharge::where('room_id',$room->id)->whereDate('period',$d['period'].'-01')->first();
  $rent=(int)($charge?->billing_readings['rent_total_cents']??$room->price*100);$plan=UnitBilling::plan($room,$d['period'],$rent,false,$d['utility_from']??null,$d['utility_to']??null);
  $previous=UnitUtilityCharge::where('room_id',$room->id)->whereDate('period','<',$d['period'].'-01')->whereNotNull('billing_readings')->latest('period')->first();
  return response()->json(['monthly_rent'=>number_format($rent/100,2,'.',''),'tenant_count'=>count($plan['ids']),'roster_ids'=>$plan['ids'],'utility_days'=>$plan['days'],'utility_from'=>$plan['window']['from'],'utility_to'=>$plan['window']['to'],'allocation_basis'=>$plan['basis'],'rental_basis'=>$plan['rentalBasis'],'rental_shares'=>$plan['rentals'],'rent_locked'=>isset($plan['saved']['rent_total_cents']) || count($plan['issued'])>0,
   'recipients'=>array_map(fn($x)=>['tenancy_id'=>$x['tenancy']->id,'rent_cents'=>$x['rent'],'advance_cents'=>$x['advance'],'available_cents'=>(string)$x['credits']->sum('remaining_cents'),'final_month'=>$x['final']],$plan['recipients']),
   'recipient_count'=>count($plan['recipients']),'already_issued_count'=>count($plan['issued']),'snapshot'=>$plan['saved'],'previous_readings'=>$previous?->billing_readings,
   'issued_bills_url'=>route('admin.utilities.index',['room_id'=>$room->id,'period'=>$d['period']]),
   'advance_url'=>route('admin.rent-advances.create',['room_id'=>$room->id,'period'=>$d['period']])])->header('Cache-Control','private, no-store');
 }
 public function store(Request $r){
  $rules=['room_id'=>['required','integer','exists:rooms,id'],'period'=>['required','date_format:Y-m'],'due_date'=>['required','date'],
   'utility_from'=>['nullable','date_format:Y-m-d'],'utility_to'=>['nullable','date_format:Y-m-d'],
   'monthly_rent'=>['required','numeric','decimal:0,2','min:0','max:99999999.99']];
  foreach(['electricity','water'] as $key){foreach(['previous','present'] as $field)$rules[$key.'_'.$field]=['required','numeric','decimal:0,3','min:0','max:9999999.999'];$rules[$key.'_rate']=['required','numeric','decimal:0,4','min:0','max:9999.9999'];}
  $d=$r->validate($rules);$bills=UnitBilling::issue($d,$r->user()->id);
  return redirect()->route('admin.utilities.index',['room_id'=>$d['room_id'],'period'=>$d['period']])->with('status',$bills->count().' tenant bill(s) issued. Every recipient received an in-app notification. Existing bills were preserved.');
 }
}
