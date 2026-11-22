@extends('layouts.admin')
@section('title', 'Inquiry Details')

@section('content')
@include('components.back-button', ['href' => route('admin.inquiries.index'), 'label' => 'Back to Inquiries & Messages'])
<h1>Inquiry · {{ $inquiry->full_name }}</h1><section class="card admin-form"><p>{{ $inquiry->email }} · {{ $inquiry->contact_number ?? 'No phone provided' }}</p><p class="muted">{{ $inquiry->room?->name ?? 'General inquiry' }} · {{ $inquiry->created_at->format('M j, Y') }}</p><p class="preserve-lines">{{ $inquiry->message }}</p>
@foreach($inquiry->replies as $reply)<article class="reply"><p class="preserve-lines">{{ $reply->body }}</p><p class="muted small">{{ $reply->created_at->format('M j, Y g:i A') }} · {{ $reply->emailed_at ? 'Handed to mail service' : 'Saved reply' }}</p></article>@endforeach
<form method="POST" action="{{ route('admin.inquiries.reply', $inquiry) }}">@csrf<div class="field"><label for="body">Reply</label><textarea id="body" name="body" maxlength="5000" placeholder="Type your reply here..." required>{{ old('body') }}</textarea></div><label class="check"><input name="send_email" type="checkbox" value="1" @checked(old('send_email'))> Also send by email (requires configured mail service)</label><div class="card-actions"><button class="btn btn-primary" type="submit">Save / Send Reply</button><a class="btn btn-outline" href="mailto:{{ $inquiry->email }}">Open Email App</a></div></form>
</section>
@endsection
