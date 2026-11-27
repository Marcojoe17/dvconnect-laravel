@extends('layouts.admin')
@section('title', 'Unit Occupancy Report')

@section('content')
@include('components.back-button', ['href' => route('admin.reports.index', ['year' => $year]), 'label' => 'Back to Reports'])
<h1>Unit Occupancy Report</h1>@include('admin.reports._nav')
<p class="muted small">Current room assignments as of {{ today()->format('M j, Y') }}. This view shows current occupancy, independent of the selected financial report year.</p>
<div class="admin-stats"><div class="card stat"><span class="muted">Total Units</span><strong>{{ $totalRooms }}</strong></div><div class="card stat"><span class="muted">Occupied Units</span><strong>{{ $occupiedRooms }}</strong></div><div class="card stat"><span class="muted">Available Units</span><strong>{{ $availableRooms }}</strong></div><div class="card stat"><span class="muted">Occupancy Rate</span><strong>{{ $occupancyRate }}%</strong></div></div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Type</th><th>Capacity</th><th>Status</th><th>Tenants</th></tr></thead><tbody>@forelse($rooms as $room)<tr><td>{{ $room->name }}</td><td>{{ $room->type_label }}</td><td>{{ $room->tenancies->count() }} / {{ $room->capacity }}</td><td>{{ $room->tenancies->isNotEmpty() ? 'Occupied' : ($room->status === 'available' ? 'Available' : 'Reserved / Unavailable') }}</td><td>@forelse($room->tenancies as $tenancy)<a href="{{ route('admin.tenants.show', $tenancy->user_id) }}">{{ $tenancy->user->name }}</a>{{ $loop->last ? '' : ', ' }}@empty — @endforelse</td></tr>@empty<tr><td colspan="5" class="muted">No rooms registered.</td></tr>@endforelse</tbody></table></div>
@endsection
