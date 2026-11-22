@extends('layouts.admin')
@section('title', 'Account Created Confirmation')
@section('content')<section class="card portal-form status-card"><span class="status-symbol">✓</span><h1>{{ ($reservation->occupant_count??1)>1?'Accounts Created':'Account Created' }}</h1><p>{{ $reservation->occupant_count??1 }} {{ ($reservation->occupant_count??1)===1?'tenant is':'tenants are' }} assigned to {{ $reservation->room->name }}.</p>
@foreach($reservation->members as $member)<p><strong>{{ $member->full_name }}</strong> · {{ $member->email }}<br>{{ $member->tenant->account_setup_pending ? 'Setup link sent through the configured email service' : 'Account setup complete' }}</p>@endforeach
<p>Each tenant chooses their own password. Ask them to check their inbox and spam folder.</p><a class="btn btn-primary" href="{{ route('admin.reservations.index') }}">Back to Reservation Management</a></section>@endsection
