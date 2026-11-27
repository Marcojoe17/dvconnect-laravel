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
   $payments=Payment::with('bill.tenancy.room','bill.tenancy.user')->where('status','confirmed')->whereDate('paid_on','>=',$from)->whereDate('paid_on','<=',$to)
    ->when($unit,fn($q)=>$q->whereHas('bill.tenancy',fn($t)=>$t->where('room_id',$unit)))
    ->when($kind!=='all',fn($q)=>$q->whereHas('bill',fn($b)=>$kind==='utilities'?$b->whereIn('type',['utilities','water','electricity']):$b->where('type',$kind)))->get();
   foreach($payments as $p)$rows->push(['date'=>$p->paid_on->toDateString(),'receipt'=>'PAY-'.$p->id,'unit'=>$p->bill->tenancy->room->name,'person'=>$p->bill->tenancy->user->name,'category'=>in_array($p->bill->type,['water','electricity'])?'utilities':$p->bill->type,'description'=>$p->bill->title,'method'=>$p->method,'amount'=>$p->amount_cents]);
  }
  if(in_array($kind,['all','downpayment'])){
   $deposits=Reservation::with('room')->where('status','completed')->whereNotNull('confirmed_at')->whereBetween('confirmed_at',[Carbon::parse($from)->startOfDay(),Carbon::parse($to)->endOfDay()])->when($unit,fn($q)=>$q->where('room_id',$unit))->get();
   foreach($deposits as $p)$rows->push(['date'=>$p->confirmed_at->toDateString(),'receipt'=>'RES-'.$p->id,'unit'=>$p->room->name,'person'=>$p->full_name,'category'=>'downpayment','description'=>$p->coverage_note?:'Reservation downpayment','method'=>$p->payment_method,'amount'=>$p->downpayment_cents]);
  }
  $rows=$rows->sortBy(fn($row)=>$row['date'].' '.$row['receipt'])->values();
  if(($d['format']??'html')==='csv'){
   return response()->streamDownload(function()use($rows){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");$write=fn($row)=>fputcsv($f,$row,',','"','');$write(['Date','Receipt','Unit','Tenant / Applicant','Category','Description','Method','Confirmed Amount PHP']);foreach($rows as $row){$row['amount']=number_format($row['amount']/100,2,'.','');$line=array_map(fn($v)=>preg_match('/^\s*[=+\-@]/',(string)$v)?"'".$v:$v,array_values($row));$write($line);}fclose($f);},'dvconnect-collections-'.$from.'-to-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  }
  $days=$rows->groupBy('date')->map(fn($items,$date)=>['date'=>$date,'count'=>$items->count(),'rent'=>$items->where('category','rent')->sum('amount'),'utilities'=>$items->where('category','utilities')->sum('amount'),'deposits'=>$items->whereIn('category',['deposit','downpayment'])->sum('amount'),'other'=>$items->where('category','other')->sum('amount'),'total'=>$items->sum('amount')]);
  return response()->view('admin.reports.collections',compact('rows','days','from','to','unit','kind')+['rooms'=>Room::orderBy('unit_number')->orderBy('name')->get(),'total'=>$rows->sum('amount')])->header('Cache-Control','private, no-store');
 }
}
