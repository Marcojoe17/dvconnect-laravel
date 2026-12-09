@extends('layouts.admin')
@section('title','Conversation')
@section('content')
<div class="messaging-page"><div class="page-heading"><div><h1>Messages</h1><p class="page-intro">Read the conversation, then reply using the message box below.</p></div><div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.inquiries.index') }}">Back to Inbox</a><form method="POST" action="{{ route('admin.conversations.destroy',$conversation) }}" onsubmit="return confirm('Delete this conversation from your inbox? The tenant/guest keeps their messages. New messages will bring it back.');">@csrf @method('DELETE')<button class="btn btn-outline btn-danger" type="submit">Delete Conversation</button></form></div></div>
<div class="messenger-workspace is-thread-view">
<details class="inbox-sidebar thread-switcher" open><summary>Recent conversations <span aria-hidden="true">⌄</span></summary>@include('components.conversation-list', ['owner' => true, 'currentConversation' => $conversation])</details>
@include('components.conversation',['owner'=>true,'feedUrl'=>route('admin.conversations.feed',$conversation),'replyUrl'=>route('admin.conversations.reply',$conversation)])
</div></div>
@endsection
