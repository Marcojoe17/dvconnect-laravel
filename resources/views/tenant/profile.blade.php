@extends('layouts.tenant')
@section('title', 'My Profile')

@section('content')
<h1>My Profile</h1>
<div class="profile-header"><div class="avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</div><div><h2>{{ $user->name }}</h2><p class="muted">{{ $user->currentTenancy() ? 'Tenant' : 'Applicant' }}</p></div></div>
<form class="profile-form" method="POST" action="{{ route('tenant.profile.update') }}">
    @csrf @method('PATCH')
    <div class="form-grid">
        <div class="field"><label for="name">Full Name</label><input id="name" name="name" type="text" maxlength="120" autocomplete="name" value="{{ old('name', $user->name) }}" required>@error('name', 'profile')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="email">Email Address</label><input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="{{ old('email', $user->email) }}" required>@error('email', 'profile')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="contact_number">Contact Number</label><input id="contact_number" name="contact_number" type="tel" maxlength="30" autocomplete="tel" value="{{ old('contact_number', $user->contact_number) }}" required>@error('contact_number', 'profile')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="emergency_contact">Emergency Contact</label><input id="emergency_contact" name="emergency_contact" type="text" maxlength="190" value="{{ old('emergency_contact', $user->emergency_contact) }}">@error('emergency_contact', 'profile')<div class="error">{{ $message }}</div>@enderror</div>
    </div>
    <div class="card-actions"><button class="btn btn-primary" type="submit">Save Profile</button><a class="btn btn-outline" href="#change-password">Change Password</a></div>
</form>
<details id="change-password" class="card password-panel" @if($errors->getBag('password')->any()) open @endif>
    <summary>Change Password</summary>
    <form method="POST" action="{{ route('tenant.password.update') }}">
        @csrf @method('PUT')
        <div class="field"><label for="current_password">Current Password</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required>@error('current_password', 'password')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="password">New Password</label><input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>@error('password', 'password')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="password_confirmation">Confirm Password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></div>
        <button class="btn btn-primary" type="submit">Update Password</button>
    </form>
</details>
@endsection
