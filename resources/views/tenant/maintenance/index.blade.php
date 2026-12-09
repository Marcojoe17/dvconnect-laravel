@extends('layouts.tenant')
@section('title', 'Maintenance Requests')

@section('content')
<div class="page-heading"><div><h1>Maintenance Requests</h1><p class="page-intro">Report a repair and follow its progress.</p></div>@if($tenancy)<a class="btn btn-primary" href="{{ route('tenant.maintenance.create') }}">Report a New Issue</a>@endif</div>
<div class="table-scroll"><table class="tenant-table">
    <thead><tr><th>Date Filed</th><th>Issue Type</th><th>Unit</th><th>Date Resolved</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>@forelse($requests as $record)
        <tr><td>{{ $record->created_at->format('M j, Y') }}</td><td>{{ $record->issue_type }}</td><td>{{ $record->tenancy->room->name }}</td><td>{{ $record->resolved_on?->format('M j, Y') ?? '—' }}</td><td>@include('tenant._badge', ['status' => $record->status])</td><td><a href="{{ route('tenant.maintenance.show', $record) }}">View Request</a></td></tr>
    @empty<tr><td colspan="6" class="muted">No maintenance requests yet.</td></tr>@endforelse</tbody>
</table></div>
{{ $requests->links('tenant._pagination') }}
@if(!$tenancy) @include('tenant._unassigned') @endif
@endsection
