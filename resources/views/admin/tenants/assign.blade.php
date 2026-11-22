@extends('layouts.admin')
@section('title', 'Assign Tenant to Room')

@section('content')
@include('components.back-button', ['href' => route('admin.tenants.index'), 'label' => 'Back to Tenant Management'])
<h1>{{ $application ? 'Record Approved Occupancy' : 'Assign Tenant to Room' }}</h1>
<section class="card admin-form"><form method="POST" action="{{ route('admin.tenants.assign.store') }}">@csrf
@if($application)<input type="hidden" name="application_id" value="{{ $application->id }}"><p class="muted">Approved application #{{ $application->id }}. Record its applicant and requested room.</p>@endif
<div class="form-grid">
<div class="field"><label for="user_id">{{ $application ? 'Approved Applicant' : 'Select Tenant' }}</label><select id="user_id" name="user_id" required><option value="">Choose an account</option>@foreach($users as $tenant)<option value="{{ $tenant->id }}" @selected((int)old('user_id', $selectedUser) === $tenant->id)>{{ $tenant->name }} · {{ $tenant->email }}</option>@endforeach</select></div>
<div class="field"><label for="room_id">Assigned Room</label><select id="room_id" name="room_id" required><option value="">Choose a room</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)old('room_id', $selectedRoom) === $room->id)>{{ $room->name }} · {{ $room->type_label }} · ₱{{ number_format($room->price) }}</option>@endforeach</select></div>
<div class="field"><label for="move_in_date">Move-in Date</label><input id="move_in_date" name="move_in_date" type="date" value="{{ old('move_in_date', $application?->move_in_date?->toDateString() ?? today()->toDateString()) }}" required></div>
<div class="field"><label for="monthly_rent">Agreed Monthly Rent (₱)</label><input id="monthly_rent" name="monthly_rent" type="number" min="0" step="0.01" max="99999999.99" value="{{ old('monthly_rent', $rooms->firstWhere('id', $selectedRoom)?->price) }}" required></div>
</div><div class="card-actions"><button class="btn btn-primary" type="submit">{{ $application ? 'Record Occupancy' : 'Assign Tenant' }}</button><a class="btn btn-outline" href="{{ route('admin.tenants.index') }}">Cancel</a></div>
</form></section>
@endsection
