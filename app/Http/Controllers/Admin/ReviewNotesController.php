<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Bill,Expense,Room,Tenancy};
use App\Services\FinalRentalMonth;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class ReviewNotesController extends Controller {
 public function expenses(Request $r){
  $d=$r->validate(['category'=>['nullable','string','max:120'],'type'=>['nullable','string','max:120']]);
  $category=$d['category']??null;
  $expenses=Expense::when($category,fn($q)=>$q->where('category_label',$category))->when(!$category && ($d['type']??null),fn($q)=>$q->where('type',$d['type']))->latest('incurred_on')->paginate(20)->withQueryString();
  return view('admin.expenses.index',compact('expenses','category')+['categories'=>Expense::whereNotNull('category_label')->distinct()->orderBy('category_label')->pluck('category_label')]);
 }
 public function expenseCreate(Request $r){return view('admin.expenses.form',['selectedType'=>Expense::TYPES[$r->query('type')]??'']);}
 public function expenseStore(Request $r){
  if(!$r->exists('expense_type'))$r->merge(['expense_type'=>Expense::TYPES[$r->input('type')]??$r->input('type')]);
  $label=trim((string)$r->input('expense_type'));$combined=in_array(mb_strtolower($label),['water & electricity','water and electricity','utilities'],true);
  $d=$r->validate(['expense_type'=>['required','string','max:120'],'incurred_on'=>['required','date','before_or_equal:today'],
   'description'=>['required','string','max:190'],'note'=>['nullable','string','max:2000'],
   'amount'=>[$combined?'nullable':'required','numeric','decimal:0,2','min:0.01','max:99999999.99'],
   'water_amount'=>[$combined?'required':'nullable','numeric','decimal:0,2','min:0','max:99999999.99'],
   'electricity_amount'=>[$combined?'required':'nullable','numeric','decimal:0,2','min:0','max:99999999.99']]);
  $water=$combined?Money::cents((string)$d['water_amount']):null;$electricity=$combined?Money::cents((string)$d['electricity_amount']):null;
  $amount=$combined?$water+$electricity:Money::cents((string)$d['amount']);
  if($amount<=0 || $amount>9999999999)throw ValidationException::withMessages(['amount'=>'The total expense must be positive and within the supported amount.']);
  $type=$combined?'utilities':match(mb_strtolower($label)){'water','water (legacy)'=>'water','electricity','electricity (legacy)'=>'electricity',default=>'other'};
  Expense::create(['category_label'=>$label,'type'=>$type,'billing_month'=>substr($d['incurred_on'],0,7).'-01','incurred_on'=>$d['incurred_on'],
   'description'=>$d['description'],'note'=>$d['note']??null,'amount_cents'=>$amount,'water_cents'=>$water,'electricity_cents'=>$electricity]);
  return redirect()->route('admin.expenses.index')->with('status','Expense recorded.');
 }
 public function issuedBills(Request $r){
  $d=$r->validate(['room_id'=>['nullable','integer','exists:rooms,id'],'period'=>['nullable','date_format:Y-m']]);
  $bills=Bill::with('tenancy.room','tenancy.user','payments')->whereIn('type',['combined','utilities','water','electricity'])
   ->when($d['room_id']??null,fn($q,$id)=>$q->whereHas('tenancy',fn($t)=>$t->where('room_id',$id)))
   ->when($d['period']??null,fn($q,$month)=>$q->whereDate('period',$month.'-01'))->latest('period')->latest('id')->paginate(20)->withQueryString();
  return view('admin.utilities.index',compact('bills')+['rooms'=>Room::orderBy('unit_number')->orderBy('name')->get(),'selectedRoom'=>$d['room_id']??null,'period'=>$d['period']??'']);
 }
 public function moveOut(Request $r,Tenancy $tenancy){$d=$r->validate(['end_date'=>['required','date']]);FinalRentalMonth::schedule($tenancy,$d['end_date']);return redirect()->route('admin.tenants.show',$tenancy->user_id)->with('status','Move-out date saved. Rent advance is eligible only in that final rental month.');}
}
