@extends('layouts.admin')
@section('title', 'Maintenance Request Details')

@section('content')
@include('components.back-button', ['href' => route('admin.maintenance.index'), 'label' => 'Back to Maintenance'])
<h1>Maintenance Request Details</h1>
<section class="card admin-form"><dl class="detail-grid"><div><dt>Tenant</dt><dd>{{ $record->tenancy->user->name }}</dd></div><div><dt>Unit</dt><dd>{{ $record->tenancy->room->name }}</dd></div><div><dt>Issue</dt><dd>{{ $record->issue_type }} · {{ $record->subject }}</dd></div><div><dt>Date Filed</dt><dd>{{ $record->created_at->format('M j, Y') }}</dd></div><div><dt>Status</dt><dd>@include('tenant._badge', ['status' => $record->status])</dd></div><div><dt>Resolved On</dt><dd>{{ $record->resolved_on?->format('M j, Y') ?? '—' }}</dd></div></dl><p class="preserve-lines">{{ $record->description }}</p>
<div class="toolbar">@if($record->photo_path)<a class="btn btn-outline" href="{{ route('admin.maintenance.photo', $record) }}">Download Photo</a>@endif</div>
<form class="toolbar section-heading" method="POST" action="{{ route('admin.maintenance.update', $record) }}">@csrf @method('PATCH')
@if(in_array($record->status,['pending','scheduled']))<button class="btn btn-tan" type="submit" name="status" value="in_progress">Mark In Progress</button>@endif
@if(in_array($record->status,['pending','scheduled','in_progress']))<button class="btn btn-primary" type="submit" name="status" value="resolved">Mark Resolved</button>@endif

</form>
</section>
@endsection
