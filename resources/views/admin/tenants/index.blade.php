@extends('layouts.admin')
@section('title', 'Tenant Management')

@section('content')
<div class="page-heading"><h1>Tenant Management</h1><div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.tenants.assign') }}">Assign Tenant</a><a class="btn btn-tan" href="{{ route('admin.tenants.create') }}">Create from Reservation</a></div></div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Name</th><th>Contact</th><th>Unit</th><th>Move-in Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($users as $tenant)
@php($current = $tenant->tenancies->first(fn ($t) => in_array($t->occupancy_status, ['active', 'scheduled'])))
<tr><td>{{ $tenant->name }}</td><td>{{ $tenant->contact_number ?? '—' }}</td><td>{{ $current?->room->name ?? 'Unassigned' }}</td><td>{{ $current?->move_in_date->format('M j, Y') ?? '—' }}</td><td>@include('tenant._badge', ['status' => $current?->occupancy_status ?? 'unassigned'])</td><td><a href="{{ route('admin.tenants.show', $tenant) }}">View</a> · <a href="{{ route('admin.tenants.edit', $tenant) }}">Edit</a></td></tr>
@empty<tr><td colspan="6" class="muted">No tenant or applicant accounts yet.</td></tr>@endforelse
</tbody></table></div>{{ $users->links('tenant._pagination') }}
@endsection
