<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantNotification;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['room' => ['nullable', 'integer', 'exists:rooms,id'], 'tenant' => ['nullable', 'integer', 'exists:users,id']]);
        return view('admin.payments.index', [
            'bills' => Bill::with('payments', 'tenancy.room', 'tenancy.user')
                ->when($filters['room'] ?? null, fn ($q, $id) => $q->whereHas('tenancy', fn ($t) => $t->where('room_id', $id)))
                ->when($filters['tenant'] ?? null, fn ($q, $id) => $q->whereHas('tenancy', fn ($t) => $t->where('user_id', $id)))
                ->orderByDesc('period')->paginate(20)->withQueryString(),
            'rooms' => Room::orderBy('name')->get(), 'users' => User::where('is_admin', false)->orderBy('name')->get(),
            'selectedRoom' => $filters['room'] ?? null, 'selectedTenant' => $filters['tenant'] ?? null,
        ]);
    }
    public function transactions()
    {
        return view('admin.payments.transactions', ['payments' => Payment::with('bill.tenancy.room', 'bill.tenancy.user')->where('method', '!=', 'Cash')->latest()->paginate(20)]);
    }
    public function history()
    {
        return view('admin.payments.history', ['payments' => Payment::with('bill.tenancy.room', 'bill.tenancy.user')->latest('paid_on')->latest('id')->paginate(20)]);
    }
    public function show(Payment $payment)
    {
        return redirect()->route('admin.bills.show', ['bill'=>$payment->bill_id,'payment'=>$payment->id]);
    }
    public function proof(Payment $payment)
    {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);
        return Storage::disk('local')->download($payment->proof_path);
    }
    public function review(Request $request, Payment $payment)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['confirm', 'reject'])]]);
        $payment->review($data['decision'] === 'confirm');
        return redirect()->route('admin.bills.show', ['bill'=>$payment->bill_id,'payment'=>$payment->id])->with('status', 'Payment '.($data['decision'] === 'confirm' ? 'confirmed' : 'rejected').'.');
    }
    public function billShow(Bill $bill)
    {
        return view('admin.payments.bill', ['bill' => $bill->load('tenancy.room', 'tenancy.user', 'payments.bill.tenancy.room', 'payments.bill.tenancy.user')]);
    }

    public function createBill(Request $request)
    {
        return view($request->query('kind') === 'other' ? 'admin.payments.other-bill-form' : 'admin.payments.bill-form', ['tenancies' => Tenancy::with('user', 'room')->active()->orderBy('room_id')->orderBy('id')->get(), 'rooms'=>Room::withCount(['tenancies as active_count'=>fn($q)=>$q->active()])->orderBy('unit_number')->orderBy('name')->get(), 'otherBill' => $request->query('kind') === 'other']);
    }
    public function storeBill(Request $request)
    {
        if ($request->input('type') === 'combined') return app(UnitBillingController::class)->store($request);
        if ($request->input('type') === 'rent') throw ValidationException::withMessages(['type'=>'Use Issue Tenant Bill to calculate and notify all active tenants of a unit together.']);
        $data = $request->validate([
            'tenancy_id' => ['required', 'integer', 'exists:tenancies,id'],
            'type' => ['required', Rule::in(['rent', 'deposit', 'other'])],
            'title' => ['required', 'string', 'max:190'], 'period' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'], 'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
        ]);
        DB::transaction(function () use ($data) {
            $tenancy = Tenancy::whereKey($data['tenancy_id'])->lockForUpdate()->firstOrFail();
            if ($data['type'] === 'rent' && Bill::where('tenancy_id',$tenancy->id)->whereDate('period',$data['period'].'-01')->where('type','combined')->exists()) {
                throw ValidationException::withMessages(['period'=>'A combined monthly bill already includes the rent for this tenant and month.']);
            }
            $bill = $tenancy->bills()->create(['type' => $data['type'], 'title' => $data['title'],
                'period' => $data['period'].'-01', 'due_date' => $data['due_date'], 'amount_cents' => Money::cents((string) $data['amount'])]);
            TenantNotification::create(['user_id' => $tenancy->user_id, 'title' => 'New Bill Issued', 'body' => $bill->title.': due '.$bill->due_date->format('M j, Y').'. View Rental Payments for details.']);
        });
        return redirect()->route('admin.payments.index')->with('status', 'Bill issued to the selected tenant.');
    }
    public function record(Request $request)
    {
        $selected=$request->validate(['room_id'=>['nullable','integer','exists:rooms,id']])['room_id']??null;
        $selected=old('room_id',$selected);
        return view('admin.payments.record', ['rooms'=>Room::orderBy('unit_number')->orderBy('name')->get(),'selectedRoom'=>$selected,
            'bills' => $selected ? Bill::with('payments', 'tenancy.user', 'tenancy.room')->whereHas('tenancy',fn($q)=>$q->where('room_id',$selected))->orderByDesc('period')->get()->filter(fn ($b) => $b->balance_cents > 0 && ! $b->has_pending) : collect()]);
    }
    public function store(Request $request)
    {
        $data = $request->validate(['room_id'=>['required','integer','exists:rooms,id'],'note'=>['nullable','string','max:2000'],'bill_id' => ['required', 'integer', 'exists:bills,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'], 'reference_number' => ['nullable', 'string', 'max:100'],
        ]);
        $payment = DB::transaction(function () use ($data) {
            $bill = Bill::whereKey($data['bill_id'])->lockForUpdate()->firstOrFail();
            if((int)$bill->tenancy->room_id!==(int)$data['room_id'])throw ValidationException::withMessages(['bill_id'=>'Choose a bill belonging to the selected unit.']);
            if($bill->type==='deposit' && !filled($data['note']??null))throw ValidationException::withMessages(['note'=>'Record what this deposit covers, including any agreed damages or maintenance coverage.']);
            $amount = Money::cents((string) $data['amount']);
            if ($bill->has_pending || $amount > $bill->balance_cents) { throw ValidationException::withMessages(['amount' => 'This bill has a pending payment or the amount exceeds its balance.']); }
            $payment = $bill->payments()->create(['amount_cents' => $amount, 'method' => 'Cash', 'paid_on' => $data['paid_on'],
                'note'=>$data['note']??null,'reference_number' => $data['reference_number'] ?? null, 'pending_bill_id' => $bill->id, 'status' => 'pending']);
            $payment->review(true);
            return $payment;
        }, 3);
        return redirect()->route('admin.bills.show', ['bill'=>$payment->bill_id,'payment'=>$payment->id])->with('status', 'Cash payment recorded and confirmed.');
    }
}
