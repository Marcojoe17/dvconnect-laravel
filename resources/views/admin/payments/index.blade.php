@extends('layouts.admin')
@section('title', 'Rental Payments')

@section('content')
<div class="page-heading"><h1>Rental Payments</h1><div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.utilities.create') }}">Water &amp; Electricity</a><a class="btn btn-outline" href="{{ route('admin.bills.create') }}">Issue Bill</a><a class="btn btn-tan" href="{{ route('admin.payments.record') }}">Record Payment</a></div></div>
<div class="toolbar section-bottom"><a href="{{ route('admin.reports.collections') }}">Daily Collections &amp; Reports</a><a href="{{ route('admin.payments.online') }}">Online Transactions</a><a href="{{ route('admin.payments.history') }}">Payment History</a></div>
<form class="filter-bar" method="GET" action="{{ route('admin.payments.index') }}">
<div><label for="room">Unit</label><select id="room" name="room"><option value="">All units</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)$selectedRoom === $room->id)>{{ $room->name }}</option>@endforeach</select></div>
<div><label for="tenant">Tenant</label><select id="tenant" name="tenant"><option value="">All tenants</option>@foreach($users as $tenant)<option value="{{ $tenant->id }}" @selected((int)$selectedTenant === $tenant->id)>{{ $tenant->name }}</option>@endforeach</select></div>
<button class="btn btn-outline" type="submit">Filter</button><a href="{{ route('admin.payments.index') }}">Clear</a></form>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Tenant</th><th>Unit</th><th>Month / Bill</th><th>Amount Due</th><th>Amount Paid</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($bills as $bill)<tr><td><a href="{{ route('admin.payments.index', ['tenant' => $bill->tenancy->user_id]) }}">{{ $bill->tenancy->user->name }}</a></td><td><a href="{{ route('admin.payments.index', ['room' => $bill->tenancy->room_id]) }}">{{ $bill->tenancy->room->name }}</a></td><td>{{ $bill->period->format('M Y') }}<span class="cell-note">{{ $bill->title }}</span></td><td>₱{{ number_format($bill->amount_cents / 100, 2) }}</td><td>₱{{ number_format($bill->paid_cents / 100, 2) }}</td><td>@include('tenant._badge', ['status' => $bill->status])</td><td><a href="{{ route('admin.bills.show', $bill) }}">View Bill</a></td></tr>@empty<tr><td colspan="7" class="muted">No bills match these filters.</td></tr>@endforelse
</tbody></table></div>{{ $bills->links('tenant._pagination') }}
@endsection
