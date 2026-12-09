<?php
namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\TenantNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TenantPaymentController extends Controller
{
    private function ownBill(Request $request, int $id): Bill
    {
        return Bill::with(['tenancy.room', 'payments'])->whereHas('tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['type' => ['nullable', Rule::in(['rent', 'combined', 'rent_advance', 'utilities', 'deposit', 'water', 'electricity', 'other'])]]);
        return view('tenant.payments.index', ['bills' => Bill::with(['payments', 'tenancy.room'])
            ->whereHas('tenancy', fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($filters['type'] ?? null, fn ($q, $type) => match ($type) { 'utilities' => $q->where(fn ($sub) => $sub->whereIn('type',['utilities','water','electricity'])->orWhere(fn ($monthly) => $monthly->where('type','combined')->where(fn ($parts) => $parts->where('water_cents','>',0)->orWhere('electricity_cents','>',0)))), 'rent' => $q->whereIn('type',['rent','combined','rent_advance']), default => $q->where('type',$type) })->orderByDesc('period')->paginate(15)->withQueryString()]);
    }

    public function show(Request $request, int $bill)
    {
        return view('tenant.payments.show', ['bill' => $this->ownBill($request, $bill)]);
    }

    public function method(Request $request, int $bill)
    {
        return view('tenant.payments.method', ['bill' => $this->ownBill($request, $bill)]);
    }

    public function create(Request $request, int $bill)
    {
        $data = $request->validate(['method' => ['required', Rule::in(Payment::METHODS)]]);
        return view('tenant.payments.create', ['bill' => $this->ownBill($request, $bill), 'method' => $data['method'], 'setting' => \App\Models\SiteSetting::find(1)]);
    }

    public function store(Request $request, int $bill)
    {
        $ownBill = $this->ownBill($request, $bill);
        $data = $request->validate([
            'method' => ['required', Rule::in(Payment::METHODS)],
            'amount_paid' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'reference_number' => ['exclude_if:method,Cash', 'required_unless:method,Cash', 'nullable', 'string', 'max:100'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'proof' => ['exclude_if:method,Cash', 'required_unless:method,Cash', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['method'] === 'GCash' && ! \App\Models\SiteSetting::find(1)?->gcash_number) { throw ValidationException::withMessages(['method' => 'GCash is unavailable until the owner configures the receiving number.']); }
        // Parse decimal input into integer centavos without floating-point accounting.
        [$whole, $fraction] = array_pad(explode('.', (string) $data['amount_paid'], 2), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        $path = null;
        try {
            $payment = DB::transaction(function () use ($ownBill, $request, $data, $cents, &$path) {
                $bill = Bill::whereKey($ownBill->id)->lockForUpdate()->firstOrFail();
                if ($bill->has_pending || $bill->balance_cents === 0 || $cents > $bill->balance_cents) {
                    throw ValidationException::withMessages(['amount_paid' => 'This bill is paid, has a payment awaiting review, or the amount exceeds its balance.']);
                }
                if ($data['method'] !== 'Cash' && $request->hasFile('proof')) { $path = $request->file('proof')->store('payment-proofs', 'local'); }
                $payment = $bill->payments()->create([
                    'amount_cents' => $cents, 'method' => $data['method'],
                    'reference_number' => $data['reference_number'] ?? null,
                    'paid_on' => $data['paid_on'], 'proof_path' => $path,
                    'note' => $data['note'] ?? null, 'status' => 'pending', 'pending_bill_id' => $bill->id,
                ]);
                TenantNotification::create([
                    'user_id' => $request->user()->id, 'title' => 'Payment Submitted',
                    'body' => $bill->title.': your payment information is awaiting owner verification.',
                ]);
                \App\Models\AdminNotification::create(['title' => 'Payment Submitted', 'body' => $request->user()->name.' submitted payment details.', 'route_name' => 'admin.payments.show', 'record_id' => $payment->id]);
                return $payment;
            });
        } catch (\Throwable $e) {
            if ($path) { Storage::disk('local')->delete($path); }
            // A database uniqueness conflict also protects against simultaneous submissions.
            if ($e instanceof \Illuminate\Database\UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['amount_paid' => 'A payment for this bill is already awaiting review.']);
            }
            throw $e;
        }
        return redirect()->route('tenant.payments.submitted', $payment);
    }

    public function submitted(Request $request, int $payment)
    {
        $record = Payment::whereHas('bill.tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($payment);
        return view('tenant.payments.submitted', ['payment' => $record]);
    }

    public function history(Request $request)
    {
        return view('tenant.payments.history', ['payments' => Payment::with('bill.tenancy.room')
            ->whereHas('bill.tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->latest('paid_on')->latest('id')->paginate(15)]);
    }

    public function proof(Request $request, int $payment)
    {
        $record = Payment::whereHas('bill.tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($payment);
        abort_unless($record->proof_path && Storage::disk('local')->exists($record->proof_path), 404);
        return Storage::disk('local')->download($record->proof_path);
    }
}
