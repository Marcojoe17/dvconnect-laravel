@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('content')
<div class="container auth"><section class="card"><h1>Forgot password?</h1><p class="muted">Enter your account email to request a password reset link.</p>
@if(session('status'))<div class="alert alert-ok" role="status">{{ session('status') }}</div>@endif
<form method="POST" action="{{ route('password.email') }}">@csrf<div class="field"><label for="email">Email Address</label><input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required>@error('email')<div class="error">{{ $message }}</div>@enderror</div><button class="btn btn-primary btn-block" type="submit">Send Reset Link</button></form><p class="signup-login"><a href="{{ route('login') }}">Back to Log In</a></p>
</section></div>
@endsection
