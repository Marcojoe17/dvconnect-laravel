@extends('layouts.admin')
@section('title', 'Tenant Details')

@section('content')
@include('components.back-button', ['href' => route('admin.tenants.index'), 'label' => 'Back to Tenant Management'])
<div class="page-heading"><h1>{{ $tenant->name }}</h1><a class="btn btn-tan" href="{{ route('admin.tenants.edit', $tenant) }}">Edit Tenant</a></div>
<section class="card admin-form"><dl class="detail-grid"><div><dt>Email</dt><dd>{{ $tenant->email }}</dd></div><div><dt>Contact</dt><dd>{{ $tenant->contact_number ?? '—' }}</dd></div><div><dt>Emergency Contact</dt><dd>{{ $tenant->emergency_contact ?? '—' }}</dd></div></dl>
<div class="toolbar"><a class="btn btn-primary" href="{{ route('admin.tenants.assign', ['user' => $tenant->id]) }}">Assign Room</a><a class="btn btn-outline" href="{{ route('admin.payments.index', ['tenant' => $tenant->id]) }}">View Payments</a><form method="POST" action="{{ route('admin.tenants.invite', $tenant) }}">@csrf<button class="btn btn-outline" type="submit">Send Account Setup Link</button></form></div>
</section><h2 class="section-heading">Occupancy History</h2>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Move-in</th><th>End Date</th><th>Agreed Rent</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($tenancies as $tenancy)<tr><td><a href="{{ route('admin.rooms.show', $tenancy->room_id) }}">{{ $tenancy->room->name }}</a></td><td>{{ $tenancy->move_in_date->format('M j, Y') }}</td><td>{{ $tenancy->end_date?->format('M j, Y') ?? '—' }}</td><td>₱{{ number_format($tenancy->monthly_rent_cents / 100, 2) }}</td><td>@include('tenant._badge', ['status' => $tenancy->occupancy_status])</td><td>@if(in_array($tenancy->occupancy_status, ['active', 'scheduled']))<form method="POST" action="{{ route('admin.tenancies.end', $tenancy) }}" onsubmit="return confirm('Close this assignment now? Bill and payment history will be kept.');">@csrf<button class="link-button" type="submit">{{ $tenancy->occupancy_status === 'scheduled' ? 'Cancel Assignment' : 'End Occupancy' }}</button></form>@else — @endif</td></tr>@empty<tr><td colspan="6" class="muted">No room assignment yet.</td></tr>@endforelse
</tbody></table></div>
@endsection
