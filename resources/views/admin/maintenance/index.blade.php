@extends('layouts.admin')
@section('title', 'Maintenance Management')

@section('content')
<h1>Maintenance Management</h1><div class="table-scroll"><table class="tenant-table"><thead><tr><th>Tenant</th><th>Unit</th><th>Issue</th><th>Date Filed</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($requests as $record)<tr><td>{{ $record->tenancy->user->name }}</td><td>{{ $record->tenancy->room->name }}</td><td>{{ $record->issue_type }}</td><td>{{ $record->created_at->format('M j, Y') }}</td><td>@include('tenant._badge', ['status' => $record->status])</td><td><a href="{{ route('admin.maintenance.show', $record) }}">View</a></td></tr>@empty<tr><td colspan="6" class="muted">No maintenance requests yet.</td></tr>@endforelse
</tbody></table></div>{{ $requests->links('tenant._pagination') }}
@endsection
