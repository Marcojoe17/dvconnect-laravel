@extends('layouts.admin')
@section('title', 'Admin Notifications')

@section('content')
<h1>Notifications</h1><div class="notification-list">
@forelse($notifications as $notification)<article class="card notification {{ $notification->readers->isNotEmpty() ? 'is-read' : '' }}"><span class="notification-dot" aria-hidden="true"></span><div><h2>{{ $notification->title }}</h2><p>{{ $notification->body }}</p><time class="muted small" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y g:i A') }}</time>@if($notification->route_name && in_array($notification->route_name, ['admin.applications.show', 'admin.payments.show', 'admin.maintenance.show', 'admin.inquiries.show']))<a class="cell-note" href="{{ route($notification->route_name, $notification->record_id) }}">View Details</a>@endif</div>@if($notification->readers->isEmpty())<form method="POST" action="{{ route('admin.notifications.read', $notification) }}">@csrf @method('PATCH')<button class="btn btn-outline" type="submit">Mark as read</button></form>@else<span class="muted small">Read</span>@endif</article>@empty<div class="empty">No admin notifications yet. New applications, inquiries, payments and maintenance requests appear here.</div>@endforelse
</div>{{ $notifications->links('tenant._pagination') }}
@endsection
