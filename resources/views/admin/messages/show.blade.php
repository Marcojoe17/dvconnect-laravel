@extends('layouts.admin')
@section('title','Guest Conversation')
@section('content')@include('components.back-button',['href'=>route('admin.inquiries.index'),'label'=>'Back to Inquiries & Messages'])<h1>Guest Conversation</h1><p>{{ $conversation->guest_email }}</p>@include('components.conversation',['owner'=>true,'feedUrl'=>route('admin.conversations.feed',$conversation),'replyUrl'=>route('admin.conversations.reply',$conversation)])@endsection
