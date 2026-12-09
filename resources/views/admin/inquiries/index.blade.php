@extends('layouts.admin')
@section('title', 'Messages & Inquiries')
@section('content')
<div class="page-heading"><div><p class="eyebrow">COMMUNICATION</p><h1>Messages & Inquiries</h1><p class="page-intro">Live conversations and contact-form inquiries have separate reply options.</p></div></div>
<div class="inbox-overview">
<section class="inbox-main"><div class="section-title"><h2>Conversations</h2><span class="soft-count">{{ $conversations->total() }}</span></div><p class="muted">Open a conversation to reply directly to a tenant or guest.</p>
@include('components.conversation-list', ['threads' => $conversations, 'owner' => true])
{{ $conversations->links('tenant._pagination') }}</section>
<aside class="card inbox-explainer"><span class="thread-avatar">@include('components.icon', ['name' => 'message'])</span><h2>One conversation, one place</h2><p>Tenant and guest chat replies appear inside DVConnect.</p><p>Contact-form inquiries are listed below. Open an inquiry to save a reply or choose its email option.</p><a href="#contact-inquiries">View Contact Inquiries ↓</a><p class="muted">Counts show total conversations, not unread messages.</p></aside>
</div>
<section id="contact-inquiries" class="contact-inquiries"><div class="section-title"><h2>Contact Form Inquiries</h2><span class="soft-count">{{ $inquiries->total() }}</span></div><p class="muted">Messages submitted through the public Contact Us form.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Name</th><th>Email</th><th>Unit</th><th>Message</th><th>Date</th><th>Action</th></tr></thead><tbody>
@forelse($inquiries as $inquiry)<tr><td>{{ $inquiry->full_name }}</td><td>{{ $inquiry->email }}</td><td>{{ $inquiry->room?->name ?? 'General' }}</td><td>{{ \Illuminate\Support\Str::limit($inquiry->message, 90) }}</td><td>{{ $inquiry->created_at->format('M j, Y') }}</td><td><a href="{{ route('admin.inquiries.show', $inquiry) }}">Open Inquiry ({{ $inquiry->replies_count }})</a></td></tr>@empty<tr><td colspan="6" class="muted">No contact-form inquiries yet. New inquiries will appear here.</td></tr>@endforelse
</tbody></table></div>{{ $inquiries->links('tenant._pagination') }}
</section>
@endsection
