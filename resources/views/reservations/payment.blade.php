@extends('layouts.app')
@section('title', 'Downpayment')
@section('content')<div class="container workflow-page">
@include('components.back-button', ['href'=>route('units.show',$reservation->room),'label'=>'Back to Unit Details'])
<p class="eyebrow">RESERVE YOUR SPACE · STEP 2 OF 3</p><h1>Downpayment</h1><p>{{ $reservation->occupant_count??1 }} {{ ($reservation->occupant_count??1)===1?'person':'people' }} · One payment for this reservation</p><section class="card portal-form">
<h2>{{ $reservation->room->name }}</h2><p>Downpayment due: <strong>₱{{ number_format($reservation->downpayment_cents / 100,2) }}</strong></p>
@include('components.house-policy',['reservation'=>$reservation])
<form method="POST" action="{{ route('reservations.submit',$reservation->public_id) }}" enctype="multipart/form-data" data-payment-form>@csrf
<fieldset class="method-grid"><legend>Choose payment method</legend>
<label class="method-card"><input type="radio" name="payment_method" value="Cash" @checked(old('payment_method','Cash')==='Cash') required><strong>Cash</strong><span>Pay the owner in person. The owner confirms receipt.</span></label>
<label class="method-card"><input type="radio" name="payment_method" value="GCash" @checked(old('payment_method')==='GCash') @disabled(!$setting?->gcash_number) required><strong>GCash</strong><span>Transfer the downpayment and add proof.</span></label></fieldset>
<div data-gcash-fields @if(old('payment_method','Cash')!=='GCash') hidden @endif>
@include('components.gcash',['setting'=>$setting])
<div class="field"><label for="reference_number">GCash Reference Number</label><input id="reference_number" name="reference_number" maxlength="100" value="{{ old('reference_number') }}" data-gcash-required @required(old('payment_method')==='GCash')></div>
<div class="field"><label for="proof">Add Proof of Payment (screenshot)</label><input id="proof" type="file" name="proof" accept="image/jpeg,image/png" data-gcash-required @required(old('payment_method')==='GCash')><span class="muted">JPG or PNG, up to 5 MB. Kept private.</span></div></div>
<p class="muted">Submitting details keeps your reservation Pending. The owner must verify the downpayment before it becomes Completed. This form does not charge your GCash account.</p><button class="btn btn-primary" type="submit">Send Downpayment Details</button>
</form></section></div>@endsection
