@extends('layouts.tenant')
@section('title', 'Maintenance Request')

@section('content')
<h1>Maintenance Request</h1>
@if($tenancy)
<section class="card portal-form">
    <form method="POST" action="{{ route('tenant.maintenance.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="room">Unit</label><input id="room" type="text" value="{{ $tenancy->room->name }}" readonly></div>
            <div class="field"><label for="issue_type">Issue Type</label><select id="issue_type" name="issue_type" required>@foreach(\App\Models\MaintenanceRequest::ISSUE_TYPES as $type)<option value="{{ $type }}" @selected(old('issue_type') === $type)>{{ $type }}</option>@endforeach</select>@error('issue_type')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field full"><label for="subject">Subject</label><input id="subject" type="text" name="subject" maxlength="190" value="{{ old('subject') }}" placeholder="Leaking faucet in bathroom" required>@error('subject')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field full"><label for="description">Description</label><textarea id="description" name="description" maxlength="4000" placeholder="Describe the issue so the owner can arrange a repair." required>{{ old('description') }}</textarea>@error('description')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field full"><label for="photo">Upload Photo (optional)</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png"><span class="muted small">JPG or PNG, up to 4 MB. Stored privately.</span>@error('photo')<div class="error">{{ $message }}</div>@enderror</div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Submit Request</button><a class="btn btn-outline" href="{{ route('tenant.maintenance.index') }}">Cancel</a></div>
    </form>
</section>
@else @include('tenant._unassigned') @endif
@endsection
