@extends('layouts.admin')
@section('title', 'Create Announcement')

@section('content')
@include('components.back-button', ['href' => route('admin.announcements.index'), 'label' => 'Back to Announcements'])
<h1>Create Announcement</h1>
<section class="card admin-form"><form method="POST" action="{{ route('admin.announcements.store') }}">@csrf
<div class="field"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="190" value="{{ old('title') }}" placeholder="Enter announcement title" required></div>
<div class="field"><label for="body">Message</label><textarea id="body" name="body" maxlength="5000" placeholder="Write your announcement here..." required>{{ old('body') }}</textarea></div>
<div class="form-grid"><div class="field"><label for="room_id">Send To</label><select id="room_id" name="room_id"><option value="">All tenants</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)old('room_id') === $room->id)>All tenants in {{ $room->name }}</option>@endforeach</select></div><fieldset class="field bill-choices"><legend>Include Bill Links</legend>@foreach(['rent', 'water', 'electricity'] as $type)<label class="check"><input name="bill_types[]" type="checkbox" value="{{ $type }}" @checked(in_array($type, (array) old('bill_types', [])))>{{ ucfirst($type) }}</label>@endforeach</fieldset></div>
<p class="muted small">Bill links open each tenant's own bills. Publishing does not create new bills or send email.</p>
<div class="card-actions"><button class="btn btn-primary" type="submit">Send Announcement</button><a class="btn btn-outline" href="{{ route('admin.announcements.index') }}">Cancel</a></div>
</form></section>
@endsection
