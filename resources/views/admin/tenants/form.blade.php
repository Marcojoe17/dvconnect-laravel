@extends('layouts.admin')
@section('title', 'Tenant Account')

@section('content')
@include('components.back-button', ['href' => route('admin.tenants.index'), 'label' => 'Back to Tenant Management'])
<h1>{{ $tenant->exists ? 'Edit Tenant' : 'Add / Register Tenant' }}</h1>
<section class="card admin-form"><form method="POST" action="{{ $tenant->exists ? route('admin.tenants.update', $tenant) : route('admin.tenants.store') }}">
@csrf @if($tenant->exists) @method('PUT') @endif
<div class="form-grid">
<div class="field"><label for="name">Full Name</label><input id="name" name="name" type="text" maxlength="120" value="{{ old('name', $tenant->name) }}" required></div>
<div class="field"><label for="email">Email Address</label><input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $tenant->email) }}" required></div>
<div class="field"><label for="contact_number">Contact Number</label><input id="contact_number" name="contact_number" type="tel" maxlength="30" value="{{ old('contact_number', $tenant->contact_number) }}" required></div>
<div class="field"><label for="emergency_contact">Emergency Contact</label><input id="emergency_contact" name="emergency_contact" type="text" maxlength="190" value="{{ old('emergency_contact', $tenant->emergency_contact) }}"></div>
@if(! $tenant->exists)
<div class="field"><label for="password">Initial Password</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
<div class="field"><label for="password_confirmation">Confirm Password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
@endif
</div><div class="card-actions"><button class="btn btn-primary" type="submit">{{ $tenant->exists ? 'Save Changes' : 'Create Tenant Account' }}</button><a class="btn btn-outline" href="{{ route('admin.tenants.index') }}">Cancel</a></div>
</form></section>
@endsection
