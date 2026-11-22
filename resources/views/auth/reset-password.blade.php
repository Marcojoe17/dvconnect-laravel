@extends('layouts.auth')
@section('title', 'Set Password')
@section('content')
<div class="container auth"><section class="card"><h1>Set your password</h1>
<form method="POST" action="{{ route('password.update') }}">@csrf<input name="token" type="hidden" value="{{ $token }}">
<div class="field"><label for="email">Email Address</label><input id="email" type="email" name="email" autocomplete="email" value="{{ old('email', $email) }}" required>@error('email')<div class="error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="password">New Password</label><input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>@error('password')<div class="error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="password_confirmation">Confirm Password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></div><button class="btn btn-primary btn-block" type="submit">Set Password</button>
</form></section></div>
@endsection
