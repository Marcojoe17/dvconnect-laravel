@extends('layouts.tenant')
@section('title', 'Payment Details')

@section('content')
@include('components.back-button', ['href' => route('tenant.payments.index'), 'label' => 'Back to Rental Payments'])

<h1>Payment Details</h1>
<section class="card portal-form">
    <div class="heading-row"><h2>{{ $bill->title }}</h2>@include('tenant._badge', ['status' => $bill->status])</div>
    <dl class="bill-summary">
        <dt>Unit</dt><dd>{{ $bill->tenancy->room->name }} · {{ $bill->tenancy->room->type_label }}</dd>
        <dt>Period</dt><dd>{{ $bill->period->format('F Y') }}</dd>
        @if($bill->type==='utilities')<dt>Water Share</dt><dd>₱{{ number_format($bill->water_cents/100,2) }}</dd><dt>Electricity Share</dt><dd>₱{{ number_format($bill->electricity_cents/100,2) }}</dd>@endif<dt>Amount Due</dt><dd>₱{{ number_format($bill->amount_cents / 100, 2) }}</dd>
        <dt>Amount Paid</dt><dd>₱{{ number_format($bill->paid_cents / 100, 2) }}</dd>
        <dt>Due Date</dt><dd>{{ $bill->due_date->format('m/d/Y') }}</dd>
        <dt><strong>Balance</strong></dt><dd><strong>₱{{ number_format($bill->balance_cents / 100, 2) }}</strong></dd>
    </dl>
    @if($bill->has_pending)<p class="muted">A payment is awaiting owner verification. It will reduce your balance once confirmed.</p>@endif
    <div class="card-actions">
        @if($bill->balance_cents > 0 && ! $bill->has_pending)<a class="btn btn-tan" href="{{ route('tenant.payments.method', $bill) }}">Choose Payment Method</a>@endif
        <a class="btn btn-outline" href="{{ route('tenant.payments.index') }}">Back</a>
    </div>
</section>
@endsection
