@extends('layouts.admin')
@section('title', 'Inquiries & Messages')

@section('content')
<h1>Inquiries & Messages</h1><section class="card"><h2>Guest conversations</h2><div class="table-scroll"><table class="tenant-table"><thead><tr><th>Guest</th><th>Unit</th><th>Messages</th><th>Action</th></tr></thead><tbody>@forelse($conversations as $conversation)<tr><td>{{ $conversation->guest_name }}<span class="cell-note">{{ $conversation->guest_email }}</span></td><td>{{ $conversation->room?->name ?: 'General' }}</td><td>{{ $conversation->messages_count }}</td><td><a href="{{ route('admin.conversations.show',$conversation) }}">Respond</a></td></tr>@empty<tr><td colspan="4">No conversations yet.</td></tr>@endforelse</tbody></table></div>{{ $conversations->links('tenant._pagination') }}</section><h2>Contact form inquiries</h2>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Guest</th><th>Email</th><th>Unit of Interest</th><th>Message</th><th>Date</th><th>Action</th></tr></thead><tbody>
@forelse($inquiries as $inquiry)<tr><td>{{ $inquiry->full_name }}</td><td>{{ $inquiry->email }}</td><td>{{ $inquiry->room?->name ?? 'General' }}</td><td>{{ \Illuminate\Support\Str::limit($inquiry->message, 90) }}</td><td>{{ $inquiry->created_at->format('M j, Y') }}</td><td><a href="{{ route('admin.inquiries.show', $inquiry) }}">Respond ({{ $inquiry->replies_count }})</a></td></tr>@empty<tr><td colspan="6" class="muted">No inquiries yet.</td></tr>@endforelse
</tbody></table></div>{{ $inquiries->links('tenant._pagination') }}
@endsection
