@extends('layouts.tenant')
@section('title', 'Rental Payments')

@section('content')
<div class="page-heading"><h1>Rental Payments</h1><a class="btn btn-outline" href="{{ route('tenant.payments.history') }}">Payment History</a></div>
<form class="filter-bar" method="GET"><div><label for="type">Payment Type</label><select id="type" name="type"><option value="">All bills</option>@foreach(['rent'=>'Rent','utilities'=>'Water & Electricity','deposit'=>'Deposit','other'=>'Other'] as $key=>$label)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $label }}</option>@endforeach</select></div><button class="btn btn-outline" type="submit">Filter</button></form><div class="table-scroll"><table class="tenant-table">
    <thead><tr><th>Month / Bill</th><th>Amount Due</th><th>Amount Paid</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    @forelse($bills as $bill)
        <tr>
            <td>{{ $bill->period->format('F Y') }}<span class="cell-note">{{ $bill->title }}</span></td>
            <td>₱{{ number_format($bill->amount_cents / 100, 2) }}</td><td>₱{{ number_format($bill->paid_cents / 100, 2) }}</td>
            <td>{{ $bill->due_date->format('m/d/Y') }}</td>
            <td>@include('tenant._badge', ['status' => $bill->status])</td>
            <td><a href="{{ route('tenant.payments.show', $bill) }}">View Bill</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No bills have been issued to your account.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $bills->links('tenant._pagination') }}
<a class="btn btn-tan" href="{{ route('tenant.payments.history') }}">View Payment History</a>
@endsection
