@extends('layouts.admin')
@section('title','Record Rent Advance')
@section('content')
@include('components.back-button',['href'=>route('admin.bills.create',['room_id'=>$tenancy->room_id,'period'=>$period]),'label'=>'Back to Issue Tenant Bill'])
<h1>Record Rent Advance</h1><p class="page-intro">{{ $tenancy->user->name }} · {{ $tenancy->room->name }}. Available credit: <strong>₱{{ number_format($available/100,2) }}</strong>.</p>
<section class="card admin-form"><p>Use this only for rent advance money actually received and not already recorded. This creates one confirmed receipt and available rent credit. Do not include reservation downpayments or damages deposits.</p>
<form method="POST" action="{{ route('admin.rent-advances.store') }}">@csrf
<input type="hidden" name="tenancy_id" value="{{ $tenancy->id }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="request_key" value="{{ old('request_key',$requestKey) }}">
<div class="form-grid"><div class="field"><label for="amount">Rent Advance Received (₱)</label><input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" value="{{ old('amount') }}" required></div>
<div class="field"><label for="received_on">Date Received</label><input id="received_on" name="received_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('received_on',today()->toDateString()) }}" required></div>
<div class="field"><label for="method">Payment Method</label><select id="method" name="method" required>@foreach(\App\Models\Payment::METHODS as $method)<option value="{{ $method }}" @selected(old('method')===$method)>{{ $method }}</option>@endforeach</select></div>
<div class="field full"><label for="note">Receipt / Advance Details</label><textarea id="note" name="note" maxlength="2000" required placeholder="Explain the rent advance received, including a receipt identifier if available.">{{ old('note') }}</textarea></div></div>
<button class="btn btn-primary" type="submit">Record Advance Received</button>
</form></section>
@endsection
