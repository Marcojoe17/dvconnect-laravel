@extends('layouts.admin')
@section('title', 'Announcements')

@section('content')
<div class="page-heading"><h1>Announcements</h1><a class="btn btn-tan" href="{{ route('admin.announcements.create') }}">Create Announcement</a></div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Title</th><th>Sent To</th><th>Date Sent</th><th>Bill Links</th><th>Action</th></tr></thead><tbody>
@forelse($announcements as $announcement)<tr><td>{{ $announcement->title }}</td><td>{{ $announcement->room_id ? ($roomNames[$announcement->room_id] ?? 'Room') : 'All tenants' }}</td><td>{{ $announcement->published_at->format('M j, Y') }}</td><td>{{ $announcement->bill_types ? implode(', ', array_map('ucfirst', $announcement->bill_types)) : '—' }}</td><td><a href="{{ route('admin.announcements.show', $announcement) }}">View</a></td></tr>@empty<tr><td colspan="5" class="muted">No announcements yet.</td></tr>@endforelse
</tbody></table></div>{{ $announcements->links('tenant._pagination') }}
@endsection
