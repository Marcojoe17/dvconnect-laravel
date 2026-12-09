@extends('layouts.tenant')
@section('title', 'Payment Submitted')

@section('content')
<section class="card success tenant-success">
    <div class="tick" aria-hidden="true">✓</div><h1>Payment Submitted</h1>
    <p class="muted">@if($payment->status === 'pending')Your {{ $payment->method }} payment information for ₱{{ number_format($payment->amount_cents / 100, 2) }} has been recorded. The owner will verify it before your balance is updated.@elseif($payment->status === 'confirmed')The owner has confirmed your payment. Your bill balance has been updated.@elseThis payment was rejected. Contact the owner for details before submitting again.@endif</p>
    <p>Payment ID: #{{ $payment->id }} · @include('tenant._badge', ['status' => $payment->status])</p>
    <div class="card-actions"><a class="btn btn-primary" href="{{ route('tenant.payments.index') }}">Back to Rental Payments</a><a class="btn btn-outline" href="{{ route('tenant.payments.history') }}">View History</a></div>
</section>
@endsection
