@extends('layouts.admin')
@section('title', 'Add Unit')

@section('content')
@include('components.back-button', ['href' => route('admin.rooms.index'), 'label' => 'Back to Unit Management'])

<h1>{{ $room->exists ? 'Edit '.$room->name : 'Add Unit' }}</h1>
<section class="card admin-form"><form data-unit-editor method="POST" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" enctype="multipart/form-data">
@csrf @if($room->exists) @method('PUT') @endif
<div class="form-grid">
    <div class="field"><label for="unit_number">Unit Number</label><input id="unit_number" name="unit_number" type="number" inputmode="numeric" min="1" max="999999" step="1" value="{{ old('unit_number', $room->unit_number) }}" required><small class="muted">Numbers only. Each unit number must be unique.</small></div>
    <div class="field"><label for="type">Unit Type</label><select id="type" name="type" data-unit-type required>@foreach(\App\Models\Room::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('type', $room->type) === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="field"><label for="price">Total Monthly Rent (₱)</label><input id="price" name="price" type="number" min="0" step="1" max="99999999" value="{{ old('price', $room->price) }}" required></div>
    <div class="field" data-residential-field @if(old('type',$room->type)==='commercial') hidden @endif>
        <label for="capacity">Number of Pax (Maximum Tenants)</label>
        <select id="capacity" name="capacity" aria-describedby="capacity-help" data-residential-required="true" @if(old('type',$room->type)==='commercial') disabled @else required @endif>
            @foreach(range(1, 12) as $count)
                <option value="{{ $count }}" @selected((int) old('capacity', $room->capacity ?? 1) === $count)>{{ $count }} {{ $count === 1 ? 'Tenant' : 'Tenants' }}</option>
            @endforeach
            @if($room->exists && (int) $room->capacity > 12)
                <option value="{{ $room->capacity }}" @selected((int) old('capacity', $room->capacity) === (int) $room->capacity)>{{ $room->capacity }} Tenants (existing capacity)</option>
            @endif
        </select>
        <span id="capacity-help" class="muted">Choose 1–12 tenants. This sets the maximum group size for this unit; existing occupants and confirmed reservations reduce the available places.</span>
    </div>
    <div class="field"><label for="size_sqm">Unit Size (sqm)</label><input id="size_sqm" name="size_sqm" type="number" min="1" max="65535" value="{{ old('size_sqm', $room->size_sqm) }}"></div>
    <div class="field" data-residential-field @if(old('type',$room->type)==='commercial') hidden @endif><label for="bedroom_count">Bedrooms</label><input id="bedroom_count" name="bedroom_count" data-residential-required="true" type="number" min="1" max="50" value="{{ old('bedroom_count', $room->bedroom_count ?? 1) }}" @if(old('type',$room->type)==='commercial') disabled @else required @endif></div>
    <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="available" @selected(old('status', $room->status) === 'available')>Available</option><option value="occupied" @selected(old('status', $room->status) === 'occupied')>Occupied / Reserved</option></select></div>
    <fieldset class="field full amenities-checklist"><legend>Amenities</legend><div class="amenity-options">
    @foreach(array_unique(array_merge(\App\Models\Room::AMENITIES, $room->amenities ?? [])) as $amenity)
        <label class="check"><input type="checkbox" name="amenities[]" value="{{ $amenity }}" @checked(in_array($amenity, (array)old('amenities', $room->amenities ?? []), true))> {{ $amenity }}</label>
    @endforeach
    </div></fieldset>
    <div class="field full"><label for="description">Description</label><textarea id="description" name="description" maxlength="4000">{{ old('description', $room->description) }}</textarea></div>
    <div class="field full"><label for="photos_upload">Add Photos</label><input id="photos_upload" name="photos_upload[]" type="file" accept="image/jpeg,image/png" multiple><span class="muted">Up to 10 JPG/PNG photos, 4 MB each. First photo is the cover. New uploads replace the current gallery.</span></div>
</div><p class="field-help">Downpayment is calculated automatically as twice this unit’s monthly rent: one month security/maintenance deposit plus one month last-month rent advance.</p><div class="card-actions"><button class="btn btn-primary" type="submit">{{ $room->exists ? 'Save Changes' : 'Add Unit' }}</button><a class="btn btn-outline" href="{{ route('admin.rooms.index') }}">Cancel</a></div>
</form></section>
@endsection
