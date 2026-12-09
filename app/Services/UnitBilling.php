<?php
namespace App\Services;
use App\Models\{Bill,RentAdvanceCredit,Room,Tenancy,TenantNotification,UnitUtilityCharge};
use App\Support\{BillingMath,Money,OccupancyAllocation};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class UnitBilling {
 public static function assignments(Room $room,string $period,bool $lock=false){
  $start=$period.'-01';$end=Carbon::parse($start)->endOfMonth()->toDateString();
  $query=Tenancy::where('room_id',$room->id)->whereDate('move_in_date','<=',today())->whereDate('move_in_date','<=',$end)
   ->where(fn($q)=>$q->whereNull('end_date')->orWhereDate('end_date','>=',$start))
   ->where(fn($q)=>$q->whereNull('closed_at')->orWhere(fn($closed)=>$closed->whereNotNull('end_date')->whereColumn('move_in_date','<=','end_date')))->orderBy('id');
  return ($lock?$query->lockForUpdate():$query)->get();
 }
 public static function plan(Room $room,string $period,int $rent,bool $lock=false,?string $utilityFrom=null,?string $utilityTo=null):array {
  $assignments=self::assignments($room,$period,$lock);
  if($assignments->isEmpty())throw ValidationException::withMessages(['room_id'=>'This unit has no current tenants or confirmed final-month move-outs to bill.']);
  $query=UnitUtilityCharge::where('room_id',$room->id)->whereDate('period',$period.'-01');
  $charge=($lock?$query->lockForUpdate():$query)->first();$saved=$charge?->billing_readings;
  if($charge && !$saved)throw ValidationException::withMessages(['period'=>'This unit/month already has bills from the earlier utilities flow. View those issued bills; historical charges were not changed.']);
  $window=OccupancyAllocation::window($period,$saved['utility_from']??$utilityFrom,$saved['utility_to']??$utilityTo);
  $days=$saved['utility_days']??OccupancyAllocation::days($assignments,$window);
  $basis=$saved?($saved['allocation_basis']??'legacy_equal'):'occupied_days_v1';
  $ids=$saved?array_map('intval',array_keys($saved['shares'])):$assignments->pluck('id')->all();sort($ids,SORT_NUMERIC);
  foreach($assignments as $tenancy)if(!in_array($tenancy->id,$ids,true))throw ValidationException::withMessages(['room_id'=>'The saved sharing roster for this unit/month differs from the current assignments. Use the existing issued bills; saved shares cannot be redistributed.']);
  if(isset($saved['rent_total_cents']) && (int)$saved['rent_total_cents']!==$rent)throw ValidationException::withMessages(['monthly_rent'=>'Use the rental total already saved for this unit and month.']);
  $rentalBasis=$saved?($saved['rental_basis']??'legacy_monthly'):'occupied_days_v1';
  $rentals=$saved['rental_shares']??($saved?null:OccupancyAllocation::rentals($rent,$assignments,$period));
  $rents=BillingMath::shares($rent,0,$ids);
  if($rentals)foreach($rentals as$id=>$part)$rents[$id]['water_cents']=(int)$part['rental_cents'];
  $bills=Bill::whereIn('tenancy_id',$assignments->pluck('id'))->whereDate('period',$period.'-01')->whereIn('type',['rent','combined','utilities','water','electricity'])->get();
  if($bills->contains(fn($b)=>$b->type!=='combined'))throw ValidationException::withMessages(['period'=>'Separate rent or utility bills already exist for this unit/month. Open the issued bills instead of charging those amounts again.']);
  foreach($bills as $bill)if((int)$bill->rental_cents!==$rents[$bill->tenancy_id]['water_cents'])throw ValidationException::withMessages(['monthly_rent'=>'The rental split must match bills already issued for this unit/month. Existing bills were preserved.']);
  $issued=$bills->pluck('tenancy_id')->all();$recipients=[];
  foreach($assignments as $tenancy){
   if(in_array($tenancy->id,$issued,true))continue;
   $creditQuery=RentAdvanceCredit::where('tenancy_id',$tenancy->id)->where('remaining_cents','>',0)->orderBy('id');
   $credits=($lock?$creditQuery->lockForUpdate():$creditQuery)->get();
   $rentShare=$rents[$tenancy->id]['water_cents'];$final=FinalRentalMonth::eligible($tenancy,$period);
   $advance=$final?min($rentShare,(int)$credits->sum('remaining_cents')):0;
   $recipients[]=['tenancy'=>$tenancy,'rent'=>$rentShare,'advance'=>$advance,'credits'=>$credits,'final'=>$final];
  }
  return compact('assignments','charge','saved','ids','recipients','issued','rent','window','days','basis','rentals','rentalBasis');
 }
 public static function issue(array $data,int $adminId){
  return DB::transaction(function()use($data,$adminId){
   $room=Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();$rent=Money::cents((string)$data['monthly_rent']);
   $plan=self::plan($room,$data['period'],$rent,true,$data['utility_from']??null,$data['utility_to']??null);
   if(!$plan['recipients'])throw ValidationException::withMessages(['period'=>'All billable tenants of this unit already have a bill for this month. No duplicate bills were created.']);
   $water=BillingMath::meter((string)$data['water_previous'],(string)$data['water_present'],(string)$data['water_rate'],'water');
   $electricity=BillingMath::meter((string)$data['electricity_previous'],(string)$data['electricity_present'],(string)$data['electricity_rate'],'electricity');
   $saved=$plan['saved'];$charge=$plan['charge'];
   if(($water['amount_cents']+$electricity['amount_cents'])>0 && $plan['window']['to']>today()->toDateString())throw ValidationException::withMessages(['utility_to'=>'Consumed utilities cannot cover future dates. Enter the actual meter coverage end date.']);
   if($plan['saved'])foreach(['utility_from'=>'from','utility_to'=>'to']as$field=>$key){if(isset($data[$field],$plan['saved'][$field]) && $data[$field]!==$plan['saved'][$field])throw ValidationException::withMessages([$field=>'Keep the utility coverage already saved with issued bills.']);}

   if($saved){
    foreach(['water'=>$water,'electricity'=>$electricity] as $key=>$meter)foreach(['previous','present','rate'] as $field){
     $places=$field==='rate'?4:3;
     if(BillingMath::scaled($meter[$field],$places,$key.'_'.$field)!==BillingMath::scaled($saved[$key][$field],$places,$key.'_'.$field))throw ValidationException::withMessages([$key.'_'.$field=>'Reuse the saved readings and rates for this unit/month.']);
    }
   }else{
    $saved=['water'=>$water,'electricity'=>$electricity,'shares'=>OccupancyAllocation::utilities($water['amount_cents'],$electricity['amount_cents'],$plan['days']),'utility_days'=>$plan['days'],'utility_from'=>$plan['window']['from'],'utility_to'=>$plan['window']['to'],'allocation_basis'=>'occupied_days_v1',
     'rental_shares'=>$plan['rentals'],'rental_basis'=>$plan['rentalBasis'],'tenant_count'=>count($plan['ids']),'rent_total_cents'=>$rent,'recorded_at'=>now()->toIso8601String()];
    $charge=UnitUtilityCharge::create(['room_id'=>$room->id,'period'=>$data['period'].'-01','due_date'=>$data['due_date'],
     'water_cents'=>$water['amount_cents'],'electricity_cents'=>$electricity['amount_cents'],'total_cents'=>$water['amount_cents']+$electricity['amount_cents'],
     'tenant_count'=>count($plan['ids']),'created_by'=>$adminId,'billing_readings'=>$saved]);
   }
   if($rent+$water['amount_cents']+$electricity['amount_cents']===0 || $rent+$water['amount_cents']+$electricity['amount_cents']>BillingMath::MAX_CENTS)throw ValidationException::withMessages(['monthly_rent'=>'The total rent and utilities must be positive and within the supported amount.']);
   $created=collect();
   foreach($plan['recipients'] as $recipient){
    $tenancy=$recipient['tenancy'];$share=$saved['shares'][$tenancy->id];$advance=$recipient['advance'];
    $amount=$recipient['rent']-$advance+$share['water_cents']+$share['electricity_cents'];
    $bill=$tenancy->bills()->create(['type'=>'combined','title'=>'Monthly Rent, Water & Electricity · '.$data['period'],'period'=>$data['period'].'-01','due_date'=>$data['due_date'],
     'amount_cents'=>$amount,'rental_cents'=>$recipient['rent'],'advance_cents'=>$advance,'water_cents'=>$share['water_cents'],'electricity_cents'=>$share['electricity_cents'],
     'unit_utility_charge_id'=>$charge->id,'monthly_key'=>$tenancy->id.':'.$data['period'],
     'billing_details'=>['water'=>$saved['water'],'electricity'=>$saved['electricity'],'tenant_count'=>$saved['tenant_count'],'recorded_at'=>$saved['recorded_at'],
      'utility_from'=>$saved['utility_from']??null,'utility_to'=>$saved['utility_to']??null,'utility_days'=>$saved['utility_days'][$tenancy->id]??null,'allocation_basis'=>$saved['allocation_basis']??'legacy_equal','rental_proration'=>$saved['rental_shares'][$tenancy->id]??null,'rental_basis'=>$saved['rental_basis']??'legacy_monthly','rent_total_cents'=>$rent,'unit_batch'=>true,'created_by'=>$adminId,'allocation'=>'rent_first','final_month_advance'=>$recipient['final']]]);
    $remaining=$advance;
    foreach($recipient['credits'] as $credit){if(!$remaining)break;$used=min($remaining,$credit->remaining_cents);$credit->decrement('remaining_cents',$used);
     DB::table('rent_advance_uses')->insert(['rent_advance_credit_id'=>$credit->id,'bill_id'=>$bill->id,'amount_cents'=>$used,'created_at'=>now(),'updated_at'=>now()]);$remaining-=$used;}
    TenantNotification::create(['user_id'=>$tenancy->user_id,'title'=>'Unit Bill Issued','body'=>$room->name.': your bill for '.$data['period'].' is ₱'.number_format($amount/100,2).' due '.$bill->due_date->format('M j, Y').'. Open Bills & Payments for details.']);
    $created->push($bill);
   }
   return $created;
  },3);
 }
}
