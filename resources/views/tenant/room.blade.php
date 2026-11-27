@extends('layouts.tenant')
@section('title', 'My Unit')

@section('content')
<h1>My Unit</h1>
@if($tenancy)
@if($tenancy->occupancy_status === 'scheduled')<div class="alert alert-ok">Your unit is assigned. Move-in is scheduled for {{ $tenancy->move_in_date->format('M j, Y') }}.</div>@endif
    <div class="tenant-room">
        <div class="photo">
            @include('rooms._photo', ['room' => $tenancy->room])
        </div>
        <section>
            <h2>{{ $tenancy->room->name }} <span class="badge badge-bad">Occupied</span></h2>
            @include('components.unit-summary',['room'=>$tenancy->room])<p>Monthly Rent: ₱{{ number_format($tenancy->monthly_rent_cents / 100, 2) }}</p>
            <p>Move-in Date: {{ $tenancy->move_in_date->format('F j, Y') }}</p>
            <p>Unit Type: {{ $tenancy->room->type_label }} · Number of Pax {{ $tenancy->room->capacity }} pax</p>
            <ul class="amenities">@foreach($tenancy->room->amenities ?? [] as $amenity)<li>{{ $amenity }}</li>@endforeach</ul>
            @if($tenancy->room->description)<p>{{ $tenancy->room->description }}</p>@endif
            <a class="btn btn-tan" href="{{ route('messages.create', ['room' => $tenancy->room_id]) }}">Message Owner</a>
        </section>
    </div>
@else
    @include('tenant._unassigned')
@endif
@endsection
