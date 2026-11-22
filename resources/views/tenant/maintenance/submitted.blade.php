@extends('layouts.tenant')
@section('title', 'Request Submitted')

@section('content')
<section class="card success tenant-success">
    <div class="tick" aria-hidden="true">✓</div><h1>Request Submitted</h1>
    <p class="muted">Your maintenance request has been sent to the owner. Check your request status or contact the owner for scheduling.</p>
    <p>Request #{{ $record->id }} · {{ $record->subject }}</p>
    <div class="card-actions"><a class="btn btn-primary" href="{{ route('tenant.dashboard') }}">Back to Dashboard</a><a class="btn btn-outline" href="{{ route('tenant.maintenance.show', $record) }}">View Request</a></div>
</section>
@endsection
