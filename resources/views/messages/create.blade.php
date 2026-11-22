@extends('layouts.app')
@section('title','Message Owner')
@section('content')<div class="container workflow-page"><h1>Message Owner</h1><p>Ask about a unit, your reservation or your move-in plans.</p>
@if($threads->isNotEmpty())<section class="card"><h2>Your conversations</h2>@foreach($threads as $thread)<p><a class="btn btn-outline" href="{{ route('messages.show',$thread->public_id) }}">{{ $thread->room?->name ?: 'General inquiry' }} · {{ $thread->guest_name }}</a></p>@endforeach</section>@endif
<section class="card portal-form"><form method="POST" action="{{ route('messages.store') }}">@csrf
@if($room)<input type="hidden" name="room_id" value="{{ $room->id }}"><h2>{{ $room->name }}</h2>@endif
<div class="field"><label for="guest_name">Full Name</label><input id="guest_name" name="guest_name" maxlength="120" value="{{ old('guest_name',auth()->user()?->name) }}" required></div><div class="field"><label for="guest_email">Email</label><input id="guest_email" name="guest_email" type="email" maxlength="190" value="{{ old('guest_email',auth()->user()?->email) }}" required></div><div class="field"><label for="body">Your Message</label><textarea id="body" name="body" maxlength="5000" required>{{ old('body') }}</textarea></div><button class="btn btn-primary" type="submit">Start Conversation</button></form></section></div>@endsection
