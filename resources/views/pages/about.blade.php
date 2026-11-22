@extends('layouts.app')
@section('title', 'About')

@section('content')
<div class="container">
    <section class="about-hero">
        <div>
            <h1>About DVConnect</h1>
            <p class="lead">DVConnect is the online home of our boarding house at Dacsville: a safe, comfortable, and affordable place for students and working professionals.</p>
            <p class="muted">Browse available rooms, send an inquiry, and apply to rent, all in one place. Tenants can also pay rent, send maintenance requests, and read announcements from the owner.</p>
            <a class="btn btn-tan" href="{{ route('units.index', ['available' => 1]) }}">View Available Units</a>
        </div>
        <div class="photo">House photo</div>
    </section>

    <section class="section" style="padding-top:1rem">
        <h2>Why stay with us</h2>
        <div class="grid grid-3">
            <div class="card card-pad"><h3>Safe</h3><p class="muted">A secure place to live, with an owner you can reach anytime.</p></div>
            <div class="card card-pad"><h3>Comfortable</h3><p class="muted">Well-ventilated rooms with a bed, closet, electric fan, Wi-Fi, and study table.</p></div>
            <div class="card card-pad"><h3>Affordable</h3><p class="muted">Monthly rates from ₱3,000, with rooms for one, two, or a small family.</p></div>
        </div>
    </section>
</div>
@endsection
