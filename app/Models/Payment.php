<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Payment extends Model
{
    public const METHODS = ['Cash', 'GCash'];
    protected $fillable = ['bill_id', 'amount_cents', 'method', 'reference_number', 'paid_on', 'proof_path', 'note', 'status', 'pending_bill_id'];
    protected $casts = ['paid_on' => 'date', 'amount_cents' => 'integer'];

    public function bill(): BelongsTo { return $this->belongsTo(Bill::class); }

    // Shared by the admin verification screen and trusted console operations.
    public function review(bool $confirmed): void
    {
        DB::transaction(function () use ($confirmed) {
            $bill = Bill::whereKey($this->bill_id)->lockForUpdate()->firstOrFail();
            $payment = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'This payment has already been reviewed.']);
            }
            if ($confirmed && $payment->amount_cents > $bill->balance_cents) {
                throw ValidationException::withMessages(['payment' => 'Payment exceeds the remaining balance.']);
            }
            $payment->update(['status' => $confirmed ? 'confirmed' : 'rejected', 'pending_bill_id' => null]);
            TenantNotification::create([
                'user_id' => $bill->tenancy->user_id,
                'title' => $confirmed ? 'Payment Confirmed' : 'Payment Needs Attention',
                'body' => $bill->title.($confirmed ? ': your payment has been confirmed.' : ': your payment was rejected. Contact the owner for details.'),
            ]);
        });
        $this->refresh();
    }
}
