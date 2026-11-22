@extends('layouts.auth')
@section('title','Account Setup Successful')
@section('content')<section class="card status-card"><span class="status-symbol">✓</span><h1>ACCOUNT SETUP SUCCESSFUL!</h1><p>Your password is ready. Log in to access your tenant dashboard.</p><a class="btn btn-primary" href="{{ route('login') }}">Proceed to Login</a></section>@endsection
