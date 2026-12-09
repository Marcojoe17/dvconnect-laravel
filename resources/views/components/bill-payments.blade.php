<section class="bill-payment-list" aria-label="Payments for this bill">
@forelse($bill->payments->sortByDesc('id') as $payment)
<details id="payment-{{ $payment->id }}" class="card payment-review-card" @if($payment->status==='pending' || request()->integer('payment')===$payment->id) open @endif>
<summary><strong>Payment #{{ $payment->id }} · ₱{{ number_format($payment->amount_cents/100,2) }}</strong><span>{{ $payment->method }} · {{ $payment->paid_on->format('M j, Y') }}</span>@include('tenant._badge',['status'=>$payment->status])</summary>
<div class="payment-review-body"><dl class="detail-grid"><div><dt>Reference</dt><dd>{{ $payment->reference_number ?: 'Not provided / Cash' }}</dd></div><div><dt>Submitted</dt><dd>{{ $payment->created_at->format('M j, Y g:i a') }}</dd></div></dl>
@if($payment->note)<p class="preserve-lines">{{ $payment->note }}</p>@endif
@if($payment->proof_path)<a class="btn btn-outline" href="{{ route('admin.payments.proof',$payment) }}">Download Payment Proof</a>@endif
@if($payment->status==='pending')<p class="field-help">Check that the money was received before confirming. Uploading a receipt alone does not confirm payment.</p><form class="toolbar" method="POST" action="{{ route('admin.payments.review',$payment) }}">@csrf<button class="btn btn-primary" type="submit" name="decision" value="confirm">Confirm Payment</button><button class="btn btn-outline" type="submit" name="decision" value="reject">Reject Payment</button></form>@endif
</div></details>
@empty<p class="muted">No payments have been submitted for this bill.</p>@endforelse
</section>
