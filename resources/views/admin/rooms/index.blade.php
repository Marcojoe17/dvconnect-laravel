@extends('layouts.admin')
@section('title', 'Unit Management')

@section('content')
<div class="page-heading"><h1>Unit Management</h1><a class="btn btn-tan" href="{{ route('admin.rooms.create') }}">Upload Unit</a></div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Type</th><th>Rent</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($rooms as $room)<tr><td><a href="{{ route('admin.rooms.show', $room) }}">{{ $room->name }}</a></td><td>{{ $room->type_label }}</td><td>₱{{ number_format($room->price, 2) }}</td><td>{{ $room->active_tenants_count }} / {{ $room->capacity }} occupants</td><td>@include('tenant._badge', ['status' => $room->availability_status])</td><td><a href="{{ route('admin.rooms.edit', $room) }}">Edit</a> · <a href="{{ route('admin.tenants.room', $room) }}">Tenants</a> · <a href="{{ route('admin.rooms.show', $room) }}">View / Delete</a></td></tr>@empty<tr><td colspan="6" class="muted">No units yet. Upload your first unit.</td></tr>@endforelse
</tbody></table></div>{{ $rooms->links('tenant._pagination') }}
@endsection
