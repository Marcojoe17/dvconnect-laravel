@extends('layouts.tenant')
@section('title', 'Maintenance Request Details')
@section('content')
@include('components.back-button', ['href' => route('tenant.maintenance.index'), 'label' => 'Back to Maintenance Requests'])
<div class="page-heading"><div><h1>Maintenance Request #{{ $record->id }}</h1><p class="page-intro">Check the repair status and the owner’s progress.</p></div>@include('tenant._badge', ['status' => $record->status])</div>
<section class="card portal-form repair-details"><h2>{{ $record->subject }}</h2><p class="muted">{{ $record->tenancy->room->name }} · {{ $record->issue_type }}</p>
<dl class="detail-grid"><div><dt>Date reported</dt><dd>{{ $record->created_at->format('M j, Y') }}</dd></div><div><dt>Date resolved</dt><dd>{{ $record->resolved_on?->format('M j, Y') ?? 'Not yet resolved' }}</dd></div></dl>
<div class="request-description"><h3>Reported issue</h3><p class="preserve-lines">{{ $record->description }}</p></div>
<div class="repair-actions">@if($record->photo_path)<a class="btn btn-outline" href="{{ route('tenant.maintenance.photo', $record) }}">Download Photo</a>@endif
</div>
</section>
@endsection
