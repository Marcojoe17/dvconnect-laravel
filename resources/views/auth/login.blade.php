@extends('layouts.auth')
@section('title', 'Log In')

@section('content')
<div class="container auth">
    <section class="card" aria-labelledby="login-title">
        <h1 id="login-title">Welcome Back</h1>
        <p class="muted" style="font-size:.9rem">Tenant & Owner Login</p>

        @if(session('status'))<div class="alert alert-ok" role="status">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="login_email">Email Address</label>
                <input autocomplete="email" id="login_email" type="email" name="email" value="{{ old('email') }}" placeholder="juan@example.com" required>
                @error('email', 'login')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="login_password">Password</label>
                <input autocomplete="current-password" id="login_password" type="password" name="password" placeholder="Enter your password" required>
                @error('password', 'login')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="auth-meta">
                <label class="check" style="margin:0;font-weight:400"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Log In</button>
        </form>
    <p class="muted">New here? Reserve a unit first. The owner will email your account setup link after confirming your downpayment.</p></section>

</div>
@endsection
