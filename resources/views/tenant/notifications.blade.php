@extends('layouts.tenant')
@section('title', 'Notifications')

@section('content')
<h1>Notifications</h1>
<div class="notification-list">
@forelse($notifications as $notification)
    <article class="card notification {{ $notification->read_at ? 'is-read' : '' }}">
        <span class="notification-dot" aria-hidden="true"></span>
        <div><h2>{{ $notification->title }}</h2><p>{{ $notification->body }}</p><time class="muted small" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y g:i A') }}</time></div>
        @if(! $notification->read_at)<form method="POST" action="{{ route('tenant.notifications.read', $notification) }}">@csrf @method('PATCH')<button class="btn btn-outline" type="submit">Mark as read</button></form>@else<span class="muted small">Read</span>@endif
    </article>
@empty<div class="empty">You're all caught up. No notifications yet.</div>@endforelse
</div>
{{ $notifications->links('tenant._pagination') }}
@endsection
