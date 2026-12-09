@extends('layouts.app')
@section('title', $room->name)

@section('content')
<div class="container">
    @include('components.back-button', ['href' => route('units.index'), 'label' => 'Back to Units'])


    <div class="detail">
        <div class="photo">
            @include('rooms._photo', ['room' => $room])
        </div>

        <div>
            <h1>{{ $room->name }}</h1>@include('components.unit-summary',['room'=>$room,'guestView'=>true])
            <div class="price">₱{{ number_format($room->price) }} / month</div>
            <p class="muted" style="color:inherit">
                {{ $room->type_label }} @unless($room->is_commercial)· {{ $room->capacity }} pax @endunless
                @if($room->size_sqm)
                    · {{ $room->size_sqm }} sqm
                @endif
            </p>
            <span class="badge {{ $room->availability_badge_class }}">{{ $room->availability_label }}</span>

            @unless($room->is_commercial)<p>{{ $room->bedroom_count }} {{ $room->bedroom_count == 1 ? 'bedroom' : 'bedrooms' }} · Up to {{ $room->capacity }} pax</p>@endunless
            @if($room->photos)<div class="unit-gallery">@foreach($room->photos as $photo)<a href="{{ asset($photo) }}" target="_blank" rel="noopener"><img src="{{ asset($photo) }}" alt="{{ $room->name }} photo {{ $loop->iteration }}" loading="lazy"></a>@endforeach</div>@endif
            @if($room->amenities)
                <h2>Amenities</h2>
                <ul class="amenities">
                    @foreach($room->amenities as $amenity)
                        <li>{{ $amenity }}</li>
                    @endforeach
                </ul>
            @endif

            @if($room->description)
                <h2>Description</h2>
                <p>{{ $room->description }}</p>
            @endif

            @include('components.house-policy',['policyRoom'=>$room])
            <div class="card-actions unit-primary-actions">
                @if($room->is_available)
                    <a class="btn btn-primary" href="{{ route('reservations.create', $room) }}">Reserve Unit</a>
                @endif
                <a class="btn btn-tan" href="{{ route('messages.create', ['room' => $room->id]) }}">Message Owner</a>
            </div>
            @unless($room->is_available)
                <p class="muted" style="margin-top:1rem">This unit is unavailable. Message the owner to ask about availability.</p>
            @endunless
        </div>
    </div>
</div>
@endsection
