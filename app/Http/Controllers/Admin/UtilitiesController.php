<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Room,Tenancy,UnitUtilityCharge,TenantNotification};
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class UtilitiesController extends Controller {
 public function index(){return view('admin.utilities.index',['charges'=>UnitUtilityCharge::with('room')->latest('period')->latest('id')->paginate(20)]);}
 public function create(){return view('admin.utilities.form',['rooms'=>Room::withCount(['tenancies as active_count'=>fn($q)=>$q->active()])->orderBy('unit_number')->orderBy('name')->get()]);}
 public function store(Request $r){
  $d=$r->validate(['room_id'=>['required','integer','exists:rooms,id'],'period'=>['required','date_format:Y-m'],'due_date'=>['required','date'],
   'water_amount'=>['required','numeric','decimal:0,2','min:0','max:99999999.99'],'electricity_amount'=>['required','numeric','decimal:0,2','min:0','max:99999999.99']]);
  DB::transaction(function()use($r,$d){
   $unit=Room::whereKey($d['room_id'])->lockForUpdate()->firstOrFail();$period=$d['period'].'-01';
   if(UnitUtilityCharge::where('room_id',$unit->id)->whereDate('period',$period)->exists())throw ValidationException::withMessages(['period'=>'Utilities have already been issued for this unit and month. Existing bills were not changed.']);
   $tenancies=Tenancy::where('room_id',$unit->id)->active()->orderBy('id')->lockForUpdate()->get();$count=$tenancies->count();
   if(!$count)throw ValidationException::withMessages(['room_id'=>'Assign an active tenant to this unit before issuing shared utilities.']);
   $water=Money::cents((string)$d['water_amount']);$electricity=Money::cents((string)$d['electricity_amount']);
   if($water+$electricity===0)throw ValidationException::withMessages(['water_amount'=>'Enter a water or electricity amount greater than zero.']);
   $charge=UnitUtilityCharge::create(['room_id'=>$unit->id,'period'=>$period,'due_date'=>$d['due_date'],'water_cents'=>$water,'electricity_cents'=>$electricity,'total_cents'=>$water+$electricity,'tenant_count'=>$count,'created_by'=>$r->user()->id]);
   foreach($tenancies as $i=>$tenancy){
    $w=intdiv($water,$count)+($i<$water%$count?1:0);$e=intdiv($electricity,$count)+(($i+($count-$water%$count))%$count<$electricity%$count?1:0);
    $tenancy->bills()->create(['type'=>'utilities','title'=>'Water & Electricity · '.$d['period'],'period'=>$period,'due_date'=>$d['due_date'],'amount_cents'=>$w+$e,'water_cents'=>$w,'electricity_cents'=>$e,'unit_utility_charge_id'=>$charge->id]);
    TenantNotification::create(['user_id'=>$tenancy->user_id,'title'=>'Utilities Bill Issued','body'=>$unit->name.': your water and electricity share is ₱'.number_format(($w+$e)/100,2).'. View Rental Payments.']);
   }
  },3);
  return redirect()->route('admin.utilities.index')->with('status','Water and electricity totalled and split among active tenants. Utilities bills issued.');
 }
}
