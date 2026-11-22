@extends('layouts.admin')
@section('title', 'Announcement Details')

@section('content')
@include('components.back-button', ['href' => route('admin.announcements.index'), 'label' => 'Back to Announcements'])
<h1>{{ $announcement->title }}</h1><section class="card admin-form"><p class="muted">{{ $room ? 'All tenants in '.$room->name : 'All tenants' }} · {{ $announcement->published_at->format('M j, Y g:i A') }}</p><p class="preserve-lines">{{ $announcement->body }}</p>@if($announcement->bill_types)<p>Bill links: {{ implode(', ', array_map('ucfirst', $announcement->bill_types)) }}</p>@endif</section>
@endsection
