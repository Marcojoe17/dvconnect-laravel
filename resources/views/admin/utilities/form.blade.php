@extends('layouts.admin')
@section('title','Water and Electricity')
@section('content')
@include('components.back-button',['href'=>route('admin.utilities.index'),'label'=>'Back to Utilities'])
<h1>Issue Water &amp; Electricity Bills</h1><p>Enter the actual unit consumption amounts. The server totals and splits them among active tenants. Each unit can be billed once per month.</p>
<section class="card admin-form"><form method="POST" action="{{ route('admin.utilities.store') }}" data-utility-form>@csrf
<div class="field"><label for="room_id">Unit Number</label><select name="room_id" id="room_id" required data-utility-unit><option value="" data-count="0">Choose a unit</option>@foreach($rooms as $room)<option value="{{ $room->id }}" data-count="{{ $room->active_count }}" @selected((int)old('room_id',request('room_id'))===$room->id)>{{ $room->name }} · {{ $room->active_count }} active tenants</option>@endforeach</select></div>
<div class="form-grid"><div class="field"><label for="period">Billing Month</label><input id="period" name="period" type="month" value="{{ old('period',today()->format('Y-m')) }}" required></div><div class="field"><label for="due_date">Due Date</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" required></div>
<div class="field"><label for="water_amount">Water Amount (₱)</label><input id="water_amount" name="water_amount" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('water_amount','0.00') }}" required data-utility-water></div>
<div class="field"><label for="electricity_amount">Electricity Amount (₱)</label><input id="electricity_amount" name="electricity_amount" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('electricity_amount','0.00') }}" required data-utility-electricity></div></div>
<p class="calculation-summary" data-utility-preview role="status">Total and share are calculated from your entries. Centavo rounding is applied when bills are saved.</p>
<button class="btn btn-primary" type="submit">Calculate &amp; Issue Bills</button></form></section>
@endsection
