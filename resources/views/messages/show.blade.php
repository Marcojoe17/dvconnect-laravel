@extends(auth()->check() && !auth()->user()->is_admin ? 'layouts.tenant' : 'layouts.app')
@section('title','Message Owner')
@section('content')
<div class="container workflow-page messaging-page">
<div class="page-heading"><div><h1>Message Owner</h1><p class="page-intro">Your conversation stays here, so you can pick up where you left off.</p></div><a class="btn btn-outline" href="{{ route('messages.create') }}">All Conversations</a></div>
<div class="messenger-workspace is-thread-view">
<details class="inbox-sidebar thread-switcher" open><summary>Recent conversations <span aria-hidden="true">⌄</span></summary>@include('components.conversation-list', ['owner' => false, 'currentConversation' => $conversation])</details>
@include('components.conversation',['owner'=>false,'feedUrl'=>route('messages.feed',$conversation->public_id),'replyUrl'=>route('messages.reply',$conversation->public_id)])
</div><p class="message-privacy">{{ auth()->check() && !auth()->user()->is_admin ? 'Private to your tenant account. Sign in to return to your messages.' : 'Private to this browser session. Use this same browser session to return to your messages.' }}</p>
</div>@endsection
