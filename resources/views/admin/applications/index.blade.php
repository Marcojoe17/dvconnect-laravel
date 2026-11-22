@extends('layouts.admin')
@section('title', 'Previous Rental Applications')

@section('content')
<h1>Previous Rental Applications</h1><div class="table-scroll"><table class="tenant-table"><thead><tr><th>Applicant</th><th>Unit</th><th>Date Applied</th><th>Identity</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($applications as $application)<tr><td>{{ $application->full_name }}</td><td>{{ $application->room->name }}</td><td>{{ $application->created_at->format('M j, Y') }}</td><td>{{ $application->identity_verified_at ? 'Verified' : 'Not yet verified' }}</td><td>@include('tenant._badge', ['status' => $application->status])</td><td><a href="{{ route('admin.applications.show', $application) }}">View</a></td></tr>@empty<tr><td colspan="6" class="muted">No rental applications yet.</td></tr>@endforelse
</tbody></table></div>{{ $applications->links('tenant._pagination') }}
@endsection
