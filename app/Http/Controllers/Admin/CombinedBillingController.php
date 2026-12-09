<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Bill, Payment, Tenancy, UnitUtilityCharge};
use App\Services\CombinedBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CombinedBillingController extends Controller
{
    public function context(Request $request)
    {
        $data = $request->validate(['tenancy_id' => ['required','integer','exists:tenancies,id'], 'period' => ['required','date_format:Y-m']]);
        $tenancy = Tenancy::with('room')->active()->findOrFail($data['tenancy_id']);
        $charge = UnitUtilityCharge::where('room_id',$tenancy->room_id)->whereDate('period',$data['period'].'-01')->first();
        $existing = Bill::where('tenancy_id',$tenancy->id)->whereDate('period',$data['period'].'-01')->whereIn('type',['rent','combined','utilities','water','electricity'])->first();
        $previous = UnitUtilityCharge::where('room_id',$tenancy->room_id)->whereDate('period','<',$data['period'].'-01')->whereNotNull('billing_readings')->latest('period')->first();
        $ids = Tenancy::where('room_id',$tenancy->room_id)->active()->orderBy('id')->pluck('id');
        return response()->json(['monthly_rent' => number_format($tenancy->monthly_rent_cents/100,2,'.',''),
            'advance_cents' => (string) CombinedBilling::availableAdvance($tenancy->id),
            'tenant_count' => $charge?->billing_readings['tenant_count'] ?? $ids->count(),
            'tenant_index' => $ids->search($tenancy->id), 'snapshot' => $charge?->billing_readings,
            'previous_readings' => $previous?->billing_readings,
            'legacy_utilities' => $charge && !$charge->billing_readings,
            'existing_bill_url' => $existing ? route('admin.bills.show',$existing) : null,
            'advance_url' => route('admin.rent-advances.create',['tenancy_id'=>$tenancy->id,'period'=>$data['period']]),
        ])->header('Cache-Control','private, no-store');
    }

    public function store(Request $request)
    {
        $rules = ['tenancy_id'=>['required','integer','exists:tenancies,id'], 'period'=>['required','date_format:Y-m'],
            'due_date'=>['required','date'],
            'monthly_rent'=>['required','numeric','decimal:0,2','min:0','max:99999999.99'],
            'advance_deduction'=>['required','numeric','decimal:0,2','min:0','max:99999999.99']];
        foreach (['electricity','water'] as $name) {
            foreach (['previous','present'] as $field) $rules[$name.'_'.$field] = ['required','numeric','decimal:0,3','min:0','max:9999999.999'];
            $rules[$name.'_rate'] = ['required','numeric','decimal:0,4','min:0','max:9999.9999'];
        }
        $bill = CombinedBilling::issue($request->validate($rules),$request->user()->id);
        return redirect()->route('admin.bills.show',$bill)->with('status','Monthly bill calculated and issued. Rent advance was applied only from recorded available credit.');
    }

    public function advanceCreate(Request $request)
    {
        $data=$request->validate(['tenancy_id'=>['nullable','integer','exists:tenancies,id'],'room_id'=>['nullable','integer','exists:rooms,id'],'period'=>['nullable','date_format:Y-m']]);
        $period=$data['period']??today()->format('Y-m');
        if(empty($data['tenancy_id']))return view('admin.payments.advance-select',['tenancies'=>Tenancy::with('user','room')->active()->when($data['room_id']??null,fn($q,$id)=>$q->where('room_id',$id))->get(),'period'=>$period,'roomId'=>$data['room_id']??null]);
        return view('admin.payments.advance-form',['tenancy'=>Tenancy::with('user','room')->active()->findOrFail($data['tenancy_id']),
            'period'=>$period,'requestKey'=>(string)Str::uuid(),'available'=>CombinedBilling::availableAdvance((int)$data['tenancy_id'])]);
    }

    public function advanceStore(Request $request)
    {
        $data = $request->validate(['tenancy_id'=>['required','integer','exists:tenancies,id'],
            'period'=>['required','date_format:Y-m'],'request_key'=>['required','uuid'],
            'amount'=>['required','numeric','decimal:0,2','min:0.01','max:99999999.99'],
            'received_on'=>['required','date','before_or_equal:today'], 'method'=>['required',Rule::in(Payment::METHODS)],
            'note'=>['required','string','max:2000']]);
        $credit=CombinedBilling::recordAdvance($data,$request->user()->id);
        return redirect()->route('admin.bills.create',['room_id'=>$credit->tenancy->room_id,'period'=>$data['period']])
            ->with('status','Rent advance received and recorded once. It can be applied only in the confirmed final rental month.');
    }
}
