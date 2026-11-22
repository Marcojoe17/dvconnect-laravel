@extends('layouts.tenant')
@section('title', 'Payment History')

@section('content')
<h1>Payment History</h1>
<div class="table-scroll"><table class="tenant-table">
    <thead><tr><th>Month / Bill</th><th>Amount</th><th>Date Paid</th><th>Method</th><th>Status</th><th>Proof</th></tr></thead>
    <tbody>@forelse($payments as $payment)
        <tr><td>{{ $payment->bill->period->format('F Y') }}<a class="cell-note" href="{{ route('tenant.payments.show', $payment->bill_id) }}">{{ $payment->bill->title }}</a></td><td>₱{{ number_format($payment->amount_cents / 100, 2) }}</td><td>{{ $payment->paid_on->format('m/d/Y') }}</td><td>{{ $payment->method }}</td><td>@include('tenant._badge', ['status' => $payment->status])</td><td>@if($payment->proof_path)<a href="{{ route('tenant.payments.proof', $payment) }}">Download receipt</a>@else — @endif</td></tr>
    @empty<tr><td colspan="6" class="muted">No payments submitted yet.</td></tr>@endforelse</tbody>
</table></div>
{{ $payments->links('tenant._pagination') }}
@endsection
