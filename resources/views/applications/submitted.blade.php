@extends('layouts.app')
@section('title', 'Application Submitted')

@section('content')
<div class="card success">
    <div class="tick" aria-hidden="true">&#10003;</div>
    <h1 style="font-size:1.4rem">Application Submitted</h1>
    <p class="muted">Thank you, {{ $name }}! The owner will review your application and contact you by email or phone.</p>
    <div class="card-actions">
        <a class="btn btn-primary" href="{{ route('home') }}">Back to Home</a>
        <a class="btn btn-outline" href="{{ route('units.index') }}">View Rooms</a>
    </div>
</div>
@endsection
