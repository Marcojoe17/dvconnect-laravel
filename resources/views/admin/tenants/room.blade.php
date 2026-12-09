@extends('layouts.admin')
@section('title', 'Unit Tenants')

@section('content')
@include('components.back-button', ['href' => route('admin.rooms.index'), 'label' => 'Back to Unit Management'])
<div class="page-heading"><h1>{{ $room->name }} · Tenants</h1><a class="btn btn-tan" href="{{ route('admin.reservations.index') }}">View Reservations</a></div>
<p class="muted">{{ $room->is_commercial ? 'Commercial lease.' : 'Unit capacity: '.$room->capacity.'.' }} Current and scheduled assignments are shown below.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Name</th><th>Contact</th><th>Move-in Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($tenancies as $tenancy)<tr><td>{{ $tenancy->user->name }}</td><td>{{ $tenancy->user->contact_number }}</td><td>{{ $tenancy->move_in_date->format('M j, Y') }}</td><td>@include('tenant._badge', ['status' => $tenancy->occupancy_status])</td><td><a href="{{ route('admin.tenants.show', $tenancy->user_id) }}">View</a></td></tr>@empty<tr><td colspan="5" class="muted">No current or scheduled tenants.</td></tr>@endforelse
</tbody></table></div>
@endsection
