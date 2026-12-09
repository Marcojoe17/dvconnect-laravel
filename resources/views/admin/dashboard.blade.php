@extends('layouts.admin')
@section('title', 'Admin Dashboard')

@section('content')
<div class="quick-links" aria-label="Quick actions"><a class="quick-link" href="{{ route('admin.reservations.index') }}">@include('components.icon', ['name' => 'clipboard'])<span><strong>Review Reservations</strong><small>Applications & downpayments</small></span><span aria-hidden="true">→</span></a><a class="quick-link" href="{{ route('admin.payments.index') }}">@include('components.icon', ['name' => 'wallet'])<span><strong>Manage Payments</strong><small>Bills & cash collections</small></span><span aria-hidden="true">→</span></a><a class="quick-link" href="{{ route('admin.inquiries.index') }}">@include('components.icon', ['name' => 'message'])<span><strong>Open Messages</strong><small>Tenant & guest conversations</small></span><span aria-hidden="true">→</span></a></div>

<h1>Welcome, {{ auth()->user()->name }}!</h1><p class="muted">Here's your overview.</p><p><a class="btn btn-outline" href="{{ route('admin.reports.collections',['from'=>today()->toDateString(),'to'=>today()->toDateString()]) }}">Today’s Sales &amp; Collections</a></p>
<div class="admin-stats">
    <div class="card stat"><span class="muted">Total Units</span><strong>{{ $totalRooms }}</strong></div>
    <div class="card stat"><span class="muted">Available Units</span><strong>{{ $availableRooms }}</strong></div>
    <div class="card stat"><span class="muted">Occupied Units</span><strong>{{ $occupiedRooms }}</strong></div>
    <div class="card stat"><span class="muted">Active Tenants</span><strong>{{ $activeTenants }}</strong></div>
</div>
<p class="muted">Reserved units awaiting tenant account creation: <strong>{{ $reservedUnits }}</strong></p>
<div class="tenant-stats">
    <div class="card stat"><span class="muted">Rent Collected This Month</span><strong>₱{{ number_format($collected / 100, 2) }}</strong></div>
    <div class="card stat"><span class="muted">Outstanding Rent · All Issued Bills</span><strong class="text-danger">₱{{ number_format($outstanding / 100, 2) }}</strong></div>
</div>
<h2>Upcoming Due Dates · Next 30 Days</h2>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Tenant</th><th>Unit</th><th>Due Date</th><th>Balance</th></tr></thead><tbody>
@forelse($upcoming as $bill)<tr><td><a href="{{ route('admin.tenants.show', $bill->tenancy->user_id) }}">{{ $bill->tenancy->user->name }}</a></td><td>{{ $bill->tenancy->room->name }}</td><td>{{ $bill->due_date->format('M j, Y') }}</td><td><a href="{{ route('admin.bills.show', $bill) }}">₱{{ number_format($bill->balance_cents / 100, 2) }}</a></td></tr>@empty<tr><td colspan="4" class="muted">No upcoming unpaid bills in the next 30 days.</td></tr>@endforelse
</tbody></table></div>
@endsection
