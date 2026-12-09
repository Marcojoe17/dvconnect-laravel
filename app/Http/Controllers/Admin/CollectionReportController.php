<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Payment,Reservation,Room};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\{Rule,ValidationException};
class CollectionReportController extends Controller {
 public function index(Request $r){
  $d=$r->validate(['from'=>['nullable','date_format:Y-m-d'],'to'=>['nullable','date_format:Y-m-d','after_or_equal:from'],
   'room_id'=>['nullable','integer','exists:rooms,id'],'kind'=>['nullable',Rule::in(['all','rent','utilities','deposit','other','downpayment'])],'format'=>['nullable',Rule::in(['html','csv'])]]);
  $from=$d['from']??today()->startOfMonth()->toDateString();$to=$d['to']??today()->toDateString();
  if($to<$from||Carbon::parse($from)->diffInDays(Carbon::parse($to))>=366)throw ValidationException::withMessages(['to'=>'Choose a date range of up to 366 days, ending on or after the start date.']);
  $unit=$d['room_id']??null;$kind=$d['kind']??'all';$rows=collect();
  if($kind!=='downpayment'){
   $payments=Payment::with('bill.tenancy.room','bill.tenancy.user','bill.payments')->where('status','confirmed')->whereDate('paid_on','>=',$from)->whereDate('paid_on','<=',$to)
    ->when($unit,fn($q)=>$q->whereHas('bill.tenancy',fn($t)=>$t->where('room_id',$unit)))
    ->get();
   foreach($payments as $p) foreach($p->collectionParts() as $category=>$amount) {
    if($kind!=='all' && $category!==$kind) continue;
    $rows->push(['date'=>$p->paid_on->toDateString(),'receipt'=>'PAY-'.$p->id,'unit'=>$p->bill->tenancy->room->name,'person'=>$p->bill->tenancy->user->name,'category'=>$category,'description'=>$p->bill->title,'method'=>$p->method,'amount'=>$amount]);
   }
  }
  if(in_array($kind,['all','downpayment','rent','deposit'])){
   $deposits=Reservation::with('room')->where('status','completed')->whereNotNull('confirmed_at')->whereBetween('confirmed_at',[Carbon::parse($from)->startOfDay(),Carbon::parse($to)->endOfDay()])->when($unit,fn($q)=>$q->where('room_id',$unit))->get();
   foreach($deposits as $p){
    $split=$p->security_deposit_cents!==null && $p->rent_advance_cents!==null;
    $parts=$split && $kind!=='downpayment'?['rent'=>(int)$p->rent_advance_cents,'deposit'=>(int)$p->security_deposit_cents]:['downpayment'=>(int)$p->downpayment_cents];
    foreach($parts as $category=>$amount){
     if($kind!=='all' && $kind!=='downpayment' && $kind!==$category)continue;
     $description=$category==='rent'?'Reservation rent advance · final month only':($category==='deposit'?'Security / maintenance deposit':($p->coverage_note?:'Reservation downpayment'));
     $rows->push(['date'=>$p->confirmed_at->toDateString(),'receipt'=>'RES-'.$p->id,'unit'=>$p->room->name,'person'=>$p->full_name,'category'=>$category,'description'=>$description,'method'=>$p->payment_method,'amount'=>$amount]);
    }
   }
  }
  $rows=$rows->sortBy(fn($row)=>$row['date'].' '.$row['receipt'])->values();
  if(($d['format']??'html')==='csv'){
   return response()->streamDownload(function()use($rows){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");$write=fn($row)=>fputcsv($f,$row,',','"','');$write(['Date','Receipt','Unit','Tenant / Applicant','Category','Description','Method','Confirmed Amount PHP']);foreach($rows as $row){$row['amount']=number_format($row['amount']/100,2,'.','');$line=array_map(fn($v)=>preg_match('/^\s*[=+\-@]/',(string)$v)?"'".$v:$v,array_values($row));$write($line);}fclose($f);},'dvconnect-collections-'.$from.'-to-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  }
  $days=$rows->groupBy('date')->map(fn($items,$date)=>['date'=>$date,'count'=>$items->pluck('receipt')->unique()->count(),'rent'=>$items->where('category','rent')->sum('amount'),'utilities'=>$items->where('category','utilities')->sum('amount'),'deposits'=>$items->whereIn('category',['deposit','downpayment'])->sum('amount'),'other'=>$items->where('category','other')->sum('amount'),'total'=>$items->sum('amount')]);
  return response()->view('admin.reports.collections',compact('rows','days','from','to','unit','kind')+['rooms'=>Room::orderBy('unit_number')->orderBy('name')->get(),'total'=>$rows->sum('amount')])->header('Cache-Control','private, no-store');
 }
}
