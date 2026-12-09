@extends('layouts.app')
@section('title', request()->routeIs('privacy') ? 'Privacy Policy' : 'Terms of Use')

@section('content')
<div class="container">@include('components.house-policy')</div>
<div class="container legal">
    <nav aria-label="On this page">
        <strong>On this page</strong>
        <a href="#terms">Terms of Use</a>
        <a href="#privacy">Privacy Policy</a>
    </nav>
    <div>
        <section id="terms" aria-labelledby="terms-title">
            <h1 id="terms-title">Terms of Use</h1>
            <h2>1. Using the site</h2>
            <p>You may browse units, submit rental applications and contact owners. You agree to provide accurate information.</p>
            <h2>2. Applications</h2>
            <p>Submitting an application does not guarantee approval or a lease. Owners decide on each application.</p>
            <h2>3. Accounts</h2>
            <p>You are responsible for keeping your password secure and for activity under your account.</p>
        </section>
        <section id="privacy" aria-labelledby="privacy-title">
            <h1 id="privacy-title">Privacy Policy</h1>
            <h2>Information we collect</h2>
            <p>Name, email, phone number and the details you enter in the rental application, including any ID you upload. We also collect payment details and receipts, maintenance requests and photos, and profile updates you submit.</p>
            <h2>How we use it</h2>
            <p>To process your application, let owners contact you and keep your account secure. We do not sell your data.</p>
            <h2>Your rights</h2>
            <p>You may request access, correction or deletion of your data by <a href="{{ route('contact') }}">contacting us</a>.</p>
        </section>
    </div>
</div>
@endsection
