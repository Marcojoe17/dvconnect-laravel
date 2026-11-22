@extends('layouts.app')
@section('title', 'Contact')

@section('content')
<div class="container section">
    <h1 class="page-title">Contact Us</h1>
    <p class="muted">Have a question about a unit? Send us a message and the owner will reply.</p>

    @if(session('status'))
        <div class="alert alert-ok" role="status">{{ session('status') }}</div>
    @endif

    <div class="contact-grid">
        <div class="card card-pad">
            <h2>Owner Information</h2>
            <dl class="info" style="margin:0">
                <dt>Owner</dt><dd>{{ $owner['name'] }}</dd>
                <dt>Contact Number</dt><dd>{{ $owner['phone'] }}</dd>
                <dt>Email Address</dt><dd>{{ $owner['email'] }}</dd>
                <dt>Location</dt><dd>{{ $owner['location'] }}</dd>
            </dl>
            <div class="photo" style="margin-top:1.4rem">Map</div>
        </div>

        <div class="card card-pad">
            <h2>Send a Message</h2>
            <form method="POST" action="{{ route('inquiries.store') }}">
                @csrf
                @if($room)<input type="hidden" name="room_id" value="{{ (int) $room }}">@endif

                <div class="field">
                    <label for="full_name">Full Name</label>
                    <input id="full_name" type="text" name="full_name" value="{{ old('full_name', auth()->user()->name ?? '') }}" placeholder="Juan Dela Cruz" required>
                    @error('full_name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="juan@example.com" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="contact_number">Contact Number</label>
                    <input id="contact_number" type="tel" name="contact_number" value="{{ old('contact_number', auth()->user()->contact_number ?? '') }}" placeholder="0912 345 6789">
                    @error('contact_number')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" placeholder="I would like to know more about your units." required>{{ old('message') }}</textarea>
                    @error('message')<div class="error">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary" type="submit">Send Message</button>
            </form>
        </div>
    </div>
</div>
@endsection
