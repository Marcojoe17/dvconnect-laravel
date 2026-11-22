@extends('layouts.tenant')
@section('title', 'Maintenance Request Details')

@section('content')
@include('components.back-button', ['href' => route('tenant.maintenance.index'), 'label' => 'Back to Maintenance Requests'])

<h1>Maintenance Request #{{ $record->id }}</h1>
<section class="card portal-form">
    <div class="heading-row"><h2>{{ $record->subject }}</h2>@include('tenant._badge', ['status' => $record->status])</div>
    <p>{{ $record->tenancy->room->name }} · {{ $record->issue_type }}</p>
    <p class="muted">Filed {{ $record->created_at->format('M j, Y') }} · Resolved: {{ $record->resolved_on?->format('M j, Y') ?? 'Not yet resolved' }}</p>
    <p class="preserve-lines">{{ $record->description }}</p>
    @if($record->photo_path)<a class="btn btn-outline" href="{{ route('tenant.maintenance.photo', $record) }}">Download Photo</a>@endif
</section>
@endsection
