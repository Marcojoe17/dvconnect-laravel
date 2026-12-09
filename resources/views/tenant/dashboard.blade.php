@extends('layouts.tenant')
@section('title', 'Dashboard')

@section('content')
<div class="quick-links" aria-label="Quick actions"><a class="quick-link" href="{{ route('tenant.payments.index') }}">@include('components.icon', ['name' => 'wallet'])<span><strong>View My Bills</strong><small>Balances & payment options</small></span><span aria-hidden="true">→</span></a><a class="quick-link" href="{{ route('tenant.maintenance.index') }}">@include('components.icon', ['name' => 'tool'])<span><strong>Request a Repair</strong><small>Report and track an issue</small></span><span aria-hidden="true">→</span></a><a class="quick-link" href="{{ route('messages.create') }}">@include('components.icon', ['name' => 'message'])<span><strong>Message Owner</strong><small>Ask a question or follow up</small></span><span aria-hidden="true">→</span></a></div>

<h1>Hello, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}!</h1>
<p class="muted">Here's your overview.</p>
@if($tenancy)
    <div class="tenant-stats">
        <a class="card stat" href="{{ route('tenant.room') }}"><span class="muted">My Unit</span><strong>{{ $tenancy->room->name }}</strong></a>
        <div class="card stat"><span class="muted">Monthly Rent</span><strong>₱{{ number_format($tenancy->monthly_rent_cents / 100, 2) }}</strong></div>
    </div>
@else
    @include('tenant._unassigned')
@endif
<h2>Recent Payment Record</h2>
<div class="table-scroll"><table class="tenant-table">
    <thead><tr><th scope="col">Month</th><th scope="col">Amount</th><th scope="col">Bill</th></tr></thead>
    <tbody>
    @forelse($payments as $payment)
        <tr><td>{{ $payment->bill->period->format('F Y') }}</td><td>₱{{ number_format($payment->amount_cents / 100, 2) }}</td><td><a href="{{ route('tenant.payments.show', $payment->bill_id) }}">{{ $payment->bill->title }}</a></td></tr>
    @empty
        <tr><td colspan="3" class="muted">No confirmed payments yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
