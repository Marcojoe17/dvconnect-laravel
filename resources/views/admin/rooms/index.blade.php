@extends('layouts.admin')
@section('title', 'Unit Management')

@section('content')
<div class="page-heading"><h1>Unit Management</h1><a class="btn btn-tan" href="{{ route('admin.rooms.create') }}">Add Unit</a></div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Type</th><th>Rent</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($rooms as $room)<tr><td>{{ $room->name }}</td><td>{{ $room->type_label }}</td><td>₱{{ number_format($room->price, 2) }}</td><td>{{ $room->is_commercial ? 'One commercial lease' : $room->available_slots.'/'.$room->capacity.' available slots' }}</td><td>@include('tenant._badge', ['status' => $room->availability_status])</td><td><a href="{{ route('admin.rooms.edit', $room) }}">Edit</a> · <a href="{{ route('admin.tenants.room', $room) }}">Tenants</a> · <a href="{{ route('admin.rooms.show', $room) }}">View Details</a></td></tr>@empty<tr><td colspan="6" class="muted">No units yet. Use Add Unit to create your first listing.</td></tr>@endforelse
</tbody></table></div>{{ $rooms->links('tenant._pagination') }}
@endsection
