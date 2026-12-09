@extends('layouts.app')
@section('title', 'Rental Application')

@section('content')
<div class="narrow">
    <div class="card card-pad">
        <h1>Rental Application</h1>
        <p class="muted">Fill out the form below to apply for a unit.</p>

        <form method="POST" action="{{ route('applications.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="full_name">Full Name</label>
                    <input id="full_name" type="text" name="full_name" value="{{ old('full_name', $user->name) }}" placeholder="Juan Dela Cruz" required>
                    @error('full_name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="juan@example.com" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="contact_number">Contact Number</label>
                    <input id="contact_number" type="tel" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}" placeholder="0912 345 6789" required>
                    @error('contact_number')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="emergency_contact">Emergency Contact</label>
                    <input id="emergency_contact" type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" placeholder="Maria Dela Cruz" required>
                    @error('emergency_contact')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="room_id">Unit Applying For</label>
                    <select id="room_id" name="room_id" required>
                        <option value="" disabled @selected(! old('room_id', $selected))>Choose a unit</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" @selected((int) old('room_id', $selected) === $room->id)>
                                {{ $room->name }} · {{ $room->type_label }} · ₱{{ number_format($room->price) }}/month
                            </option>
                        @endforeach
                    </select>
                    @error('room_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="move_in_date">Preferred Move-in Date</label>
                    <input id="move_in_date" type="date" name="move_in_date" value="{{ old('move_in_date') }}" min="{{ date('Y-m-d') }}" required>
                    @error('move_in_date')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field full">
                    <label for="valid_id">Upload Valid ID</label>
                    <label class="upload" for="valid_id">
                        Click to upload a photo of your ID
                        <input id="valid_id" type="file" name="valid_id" accept="image/*" required>
                    </label>
                    @error('valid_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field full">
                    <label for="message">Message (optional)</label>
                    <textarea id="message" name="message" placeholder="Anything you want the owner to know.">{{ old('message') }}</textarea>
                    @error('message')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Submit Application</button>
                <a class="btn btn-outline" href="{{ route('units.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
