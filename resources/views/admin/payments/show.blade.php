@extends('layouts.admin')
@section('title', 'Payment Verification')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.online'), 'label' => 'Back to Payment Transactions'])
<h1>Payment Verification</h1>
<section class="card admin-form"><dl class="detail-grid">
<div><dt>Tenant</dt><dd>{{ $payment->bill->tenancy->user->name }}</dd></div><div><dt>Unit</dt><dd>{{ $payment->bill->tenancy->room->name }}</dd></div>
<div><dt>Billing Month</dt><dd>{{ $payment->bill->title }} · {{ $payment->bill->period->format('F Y') }}</dd></div><div><dt>Payment Method</dt><dd>{{ $payment->method }}</dd></div>
<div><dt>Reference Number</dt><dd>{{ $payment->reference_number ?? '—' }}</dd></div><div><dt>Amount</dt><dd>₱{{ number_format($payment->amount_cents / 100, 2) }}</dd></div>
<div><dt>Date Paid</dt><dd>{{ $payment->paid_on->format('M j, Y') }}</dd></div><div><dt>Status</dt><dd>@include('tenant._badge', ['status' => $payment->status])</dd></div>
<div><dt>Date Submitted</dt><dd>{{ $payment->created_at->format('M j, Y g:i A') }}</dd></div></dl>
@if($payment->note)<p class="preserve-lines">{{ $payment->note }}</p>@endif
<div class="toolbar">@if($payment->proof_path)<a class="btn btn-outline" href="{{ route('admin.payments.proof', $payment) }}">Download Payment Proof</a>@endif<a class="btn btn-outline" href="{{ route('admin.bills.show', $payment->bill_id) }}">View Bill</a></div>
@if($payment->status === 'pending')<p class="muted section-heading">Check that the money has arrived before confirming. A receipt upload alone does not confirm payment.</p><form class="toolbar" method="POST" action="{{ route('admin.payments.review', $payment) }}">@csrf<button class="btn btn-primary" name="decision" value="confirm" type="submit">Confirm Payment</button><button class="btn btn-outline" name="decision" value="reject" type="submit">Reject Payment</button></form>@endif
</section>
@endsection
