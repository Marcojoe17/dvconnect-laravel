@extends('layouts.app')
@section('title', 'Rental Application')
@section('content')
@php
 $maxOccupants = min(20, \App\Support\UnitCapacity::remaining($room));
 $selectedCount = min($maxOccupants, max(1, (int) old('occupant_count', 1)));
 $rentalType = old('rental_type', $selectedCount > 1 ? 'group' : 'individual');
@endphp
<div class="container workflow-page">@include('components.back-button', ['href'=>route('units.show',$room),'label'=>'Back to Unit Details'])
<p class="eyebrow">RESERVE YOUR SPACE · STEP 1 OF 3</p><h1>Rental Application</h1><p>{{ $room->name }} · ₱{{ number_format($room->price,2) }} total monthly rent @unless($room->is_commercial)· Up to {{ $maxOccupants }} available {{ $maxOccupants === 1 ? 'place' : 'places' }}@endunless</p>
<section class="card portal-form"><form method="POST" action="{{ route('reservations.store',$room) }}" data-group-application data-max-occupants="{{ $maxOccupants }}">@csrf
<section class="rental-selection" @if($room->is_commercial) hidden @endif><h2>Rental Application</h2><div class="form-grid">
<div class="field"><label for="rental_type">Rental Type</label><select id="rental_type" name="rental_type" required><option value="individual" @selected($rentalType==='individual')>Individual</option>@if($maxOccupants > 1)<option value="group" @selected($rentalType==='group')>Group</option>@endif</select></div>
<div class="field"><label for="occupant_count">Number of Occupants (including the representative)</label><select id="occupant_count" name="occupant_count" required>@for($n=1;$n<=$maxOccupants;$n++)<option value="{{ $n }}" @selected($selectedCount===$n)>{{ $n }} {{ $n===1?'Person':'People' }}</option>@endfor</select></div></div>
<p class="muted">Person 1 is the primary applicant who fills in the form and submits one downpayment for the group. Every occupant needs their own email and receives a separate tenant account after owner confirmation.</p></section>
<p @if($room->is_commercial) hidden @endif data-occupant-summary role="status" aria-live="polite">{{ $selectedCount }} person {{ $selectedCount===1?'card':'cards' }}</p>
@for($i=0;$i<$maxOccupants;$i++)
<fieldset class="person-card" data-person-card @if($i >= $selectedCount) hidden disabled @endif>
<legend>{{ $room->is_commercial ? 'Lease Contact' : 'Person '.($i+1) }} <span class="person-role">{{ $i===0 ? 'Primary Applicant' : 'Group Member' }}</span></legend>
<div class="form-grid">
<div class="field"><label for="person_{{ $i }}_full_name">Full Name</label><input id="person_{{ $i }}_full_name" name="occupants[{{ $i }}][full_name]" value="{{ old('occupants.'.$i.'.full_name', $i===0 ? old('full_name') : '') }}" maxlength="120" autocomplete="section-person{{ $i }} name" required></div>
<div class="field"><label for="person_{{ $i }}_contact_number">Contact Number</label><input id="person_{{ $i }}_contact_number" type="tel" name="occupants[{{ $i }}][contact_number]" value="{{ old('occupants.'.$i.'.contact_number', $i===0 ? old('contact_number') : '') }}" maxlength="30" autocomplete="section-person{{ $i }} tel" required></div>
<div class="field"><label for="person_{{ $i }}_email">Email Address</label><input id="person_{{ $i }}_email" type="email" name="occupants[{{ $i }}][email]" value="{{ old('occupants.'.$i.'.email', $i===0 ? old('email') : '') }}" maxlength="190" autocomplete="section-person{{ $i }} email" required></div>
<div class="field"><label for="person_{{ $i }}_emergency_contact">Emergency Contact</label><input id="person_{{ $i }}_emergency_contact" name="occupants[{{ $i }}][emergency_contact]" value="{{ old('occupants.'.$i.'.emergency_contact', $i===0 ? old('emergency_contact') : '') }}" maxlength="190" required></div>
</div></fieldset>
@endfor
<div class="form-grid"><div class="field"><label for="move_in_date">Preferred Move-in Date (whole group)</label><input id="move_in_date" type="date" name="move_in_date" min="{{ today()->toDateString() }}" value="{{ old('move_in_date') }}" required></div>
<div class="field full"><label for="message">Message (optional)</label><textarea id="message" name="message" maxlength="4000">{{ old('message') }}</textarea></div></div>
<p class="muted" @if($room->is_commercial) hidden @endif>The total unit rent will be divided equally among the occupants. Any rounding difference is only one centavo per person. The downpayment is charged once for this reservation.</p>
@include('components.house-policy',['policyRoom'=>$room])
<label class="check"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required>I confirm these people agreed to submit their details and I accept the <a href="{{ route('terms') }}">terms and privacy policy</a>.</label>
<noscript><p>Choose the rental type and number of occupants, then enable JavaScript to show the matching person cards.</p></noscript>
<button class="btn btn-primary" type="submit">Continue to Downpayment →</button>
</form></section></div>@endsection
