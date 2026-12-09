@extends(auth()->check() && !auth()->user()->is_admin ? 'layouts.tenant' : 'layouts.app')
@section('title','Message Owner')
@section('content')
<div class="container workflow-page messaging-page">
<div class="page-heading"><div><p class="eyebrow">LET’S TALK</p><h1>Message Owner</h1><p class="page-intro">Questions about your unit, bills or move-in? Send a message here and return to this page for replies.</p></div></div>
<div class="messenger-workspace">
<section class="inbox-sidebar"><div class="inbox-title"><h2>Your conversations</h2><span class="soft-count">{{ $threads->count() }}</span></div>@include('components.conversation-list', ['owner' => false])</section>
<section class="card message-start"><div class="message-start-heading"><span class="thread-avatar">@include('components.icon', ['name' => 'message'])</span><h2>Start a conversation</h2><p>Already talking about this issue? Open that conversation on the left to keep your messages together.</p></div>
<form method="POST" action="{{ route('messages.store') }}">@csrf
@if($room)<input type="hidden" name="room_id" value="{{ $room->id }}"><p class="message-topic">About <strong>{{ $room->name }}</strong></p>@endif
@auth
@if(!auth()->user()->is_admin)<input type="hidden" name="guest_name" value="{{ auth()->user()->name }}"><p class="muted">Sending as <strong>{{ auth()->user()->name }}</strong></p>
@else<div class="field"><label for="guest_name">Your name</label><input id="guest_name" name="guest_name" maxlength="120" value="{{ old('guest_name',auth()->user()->name) }}" required></div>@endif
@else<div class="field"><label for="guest_name">Your name</label><input id="guest_name" name="guest_name" maxlength="120" value="{{ old('guest_name') }}" autocomplete="name" required></div>@endauth
<div class="field"><label for="body">What would you like to ask?</label><textarea id="body" name="body" rows="5" maxlength="5000" placeholder="Include your unit number or reservation details if helpful." required>{{ old('body') }}</textarea><small class="field-help">Up to 5,000 characters. The owner replies here in DVConnect.</small></div>
<button class="btn btn-primary" type="submit">Send First Message</button>
</form>
<p class="message-privacy">{{ auth()->check() && !auth()->user()->is_admin ? 'Your conversations are private to your tenant account.' : 'Keep this browser session to return to your guest conversations.' }}</p>
</section></div></div>
@endsection
