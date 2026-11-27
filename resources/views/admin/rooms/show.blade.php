@extends('layouts.admin')
@section('title', 'Unit Details')

@section('content')
@include('components.back-button', ['href' => route('admin.rooms.index'), 'label' => 'Back to Unit Management'])
<div class="page-heading"><h1>Unit Details</h1><a class="btn btn-tan" href="{{ route('admin.rooms.edit', $room) }}">Edit Unit</a></div>
<section class="card admin-form"><div class="tenant-room">
<div class="photo">@include('rooms._photo', ['room' => $room])</div>
<div><h2>{{ $room->name }}</h2>@include('components.unit-summary',['room'=>$room])<p>@include('tenant._badge', ['status' => $room->availability_status])</p><p>{{ $room->type_label }} · {{ $room->capacity }} pax @if($room->size_sqm) · {{ $room->size_sqm }} sqm @endif</p><p>₱{{ number_format($room->price, 2) }} / month</p><ul class="amenities">@foreach($room->amenities ?? [] as $item)<li>{{ $item }}</li>@endforeach</ul><p>{{ $room->description }}</p></div>
</div>@if($room->photos)<div class="unit-gallery">@foreach($room->photos as $photo)<a href="{{ asset($photo) }}" target="_blank" rel="noopener"><img src="{{ asset($photo) }}" alt="{{ $room->name }} photo {{ $loop->iteration }}"></a>@endforeach</div>@endif
<h2>Current Tenants</h2>@forelse($tenancies as $tenancy)<p><a href="{{ route('admin.tenants.show', $tenancy->user_id) }}">{{ $tenancy->user->name }}</a> · moved in {{ $tenancy->move_in_date->format('M j, Y') }}</p>@empty<p class="muted">No current occupants.</p>@endforelse
<div class="card-actions"><a class="btn btn-tan" href="{{ route('admin.tenants.room', $room) }}">View Tenant List</a><a class="btn btn-outline" href="{{ route('admin.payments.index', ['room' => $room->id]) }}">Payments for Unit</a><a class="btn btn-outline" href="{{ route('admin.rooms.index') }}">Back</a></div>
</section>
<form class="delete-room" method="POST" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Delete this room? Rooms with application or occupancy history cannot be deleted.');">@csrf @method('DELETE')<button class="btn btn-outline" type="submit">Delete Unused Unit</button></form>
@endsection
