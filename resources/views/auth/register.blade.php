@extends('layouts.app')
@section('title', 'Sign Up')

@section('content')
<div class="container auth signup">
    <section class="card" aria-labelledby="register-title">
        <h1 id="register-title">Create your account</h1>
        <p class="muted signup-intro">Apply for units and track your applications.</p>

        @if ($errors->getBag('register')->any())
            <div class="alert alert-error" role="alert">Please correct the highlighted fields and try again.</div>
        @endif
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" placeholder="Juan Dela Cruz" autocomplete="name" required value="{{ old('name') }}" maxlength="120" aria-invalid="{{ $errors->getBag('register')->has('name') ? 'true' : 'false' }}" @error('name', 'register') aria-describedby="name-error" @enderror>
                @error('name', 'register')<div class="error" id="name-error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required value="{{ old('email') }}" maxlength="190" aria-invalid="{{ $errors->getBag('register')->has('email') ? 'true' : 'false' }}" @error('email', 'register') aria-describedby="email-error" @enderror>
                @error('email', 'register')<div class="error" id="email-error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="contact_number">Phone number</label>
                <input id="contact_number" type="tel" name="contact_number" placeholder="09XX XXX XXXX" autocomplete="tel" required value="{{ old('contact_number') }}" maxlength="30" aria-invalid="{{ $errors->getBag('register')->has('contact_number') ? 'true' : 'false' }}" @error('contact_number', 'register') aria-describedby="contact_number-error" @enderror>
                @error('contact_number', 'register')<div class="error" id="contact_number-error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required minlength="8" aria-invalid="{{ $errors->getBag('register')->has('password') ? 'true' : 'false' }}" @error('password', 'register') aria-describedby="password-error" @enderror>
                @error('password', 'register')<div class="error" id="password-error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter password" autocomplete="new-password" required minlength="8" aria-invalid="{{ $errors->getBag('register')->has('password_confirmation') ? 'true' : 'false' }}" @error('password_confirmation', 'register') aria-describedby="password_confirmation-error" @enderror>
                @error('password_confirmation', 'register')<div class="error" id="password_confirmation-error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <div class="signup-consent">
                    <input id="terms" type="checkbox" name="terms" value="1" required @checked(old('terms')) aria-invalid="{{ $errors->getBag('register')->has('terms') ? 'true' : 'false' }}" @error('terms', 'register') aria-describedby="terms-error" @enderror>
                    <label for="terms">I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms</a> and <a href="{{ route('privacy') }}#privacy" target="_blank" rel="noopener">Privacy Policy</a></label>
                </div>
                @error('terms', 'register')<div class="error" id="terms-error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-tan btn-block" type="submit">Create Account</button>
        </form>
        <p class="signup-login">Already have an account? <a href="{{ route('login') }}">Log In</a></p>
    </section>
</div>
@endsection
