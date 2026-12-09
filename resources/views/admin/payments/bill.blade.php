@extends('layouts.admin')
@section('title', 'Bill Details')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<h1>{{ $bill->title }}</h1>
<section class="card admin-form"><dl class="detail-grid"><div><dt>Tenant / Unit</dt><dd>{{ $bill->tenancy->user->name }} · {{ $bill->tenancy->room->name }}</dd></div><div><dt>Status</dt><dd>@include('tenant._badge', ['status' => $bill->status])</dd></div><div><dt>Amount Due</dt><dd>₱{{ number_format($bill->amount_cents / 100, 2) }}</dd></div><div><dt>Confirmed Paid</dt><dd>₱{{ number_format($bill->paid_cents / 100, 2) }}</dd></div><div><dt>Balance</dt><dd>₱{{ number_format($bill->balance_cents / 100, 2) }}</dd></div><div><dt>Due Date</dt><dd>{{ $bill->due_date->format('M j, Y') }}</dd></div></dl>
@include('components.monthly-bill-summary', ['bill' => $bill])

@if($bill->balance_cents > 0 && ! $bill->has_pending)<a class="btn btn-tan" href="{{ route('admin.payments.record', ['bill' => $bill->id, 'room_id'=>$bill->tenancy->room_id]) }}">Record Cash Payment</a>@endif
</section><h2 class="section-heading">Payment Submissions</h2>
@include('components.bill-payments', ['bill' => $bill])
@endsection
