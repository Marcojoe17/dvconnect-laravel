@extends('layouts.app')
@section('title', 'Reservation Status')
@section('content')<div class="container workflow-page"><p class="eyebrow">RESERVE YOUR SPACE · STEP 3 OF 3</p><h1>Reservation Status</h1><p>{{ $reservation->occupant_count??1 }} {{ ($reservation->occupant_count??1)===1?'person':'people' }} · Primary applicant: {{ $reservation->full_name }}</p><section class="card portal-form status-card">
<span class="status-symbol" aria-hidden="true">{{ $reservation->status==='completed' ? '✓' : ($reservation->status==='cancelled' ? '×' : '…') }}</span>
<h2>{{ ucfirst($reservation->status) }}</h2><p>{{ $reservation->room->name }} · {{ $reservation->full_name }}</p><p>Downpayment: ₱{{ number_format($reservation->downpayment_cents / 100,2) }} · {{ $reservation->payment_method ?: 'Not submitted' }}</p>
@if($reservation->status==='completed')<p>The owner confirmed your downpayment. Watch your email for your tenant account setup link.</p>
@elseif($reservation->status==='cancelled')<p>Your reservation is cancelled. Contact the owner about any payment already sent.</p>
@elseif($reservation->submitted_at)<p>Your payment details have been submitted. Waiting for the owner to verify the downpayment.</p>
@else<p>Finish submitting your downpayment details.</p><a class="btn btn-primary" href="{{ route('reservations.payment',$reservation->public_id) }}">Continue Downpayment</a>@endif
<p class="muted">Keep this page bookmarked and use the same browser. Your reservation details are private to this browser session.</p>
<div class="card-actions"><a class="btn btn-outline" href="{{ route('reservations.status',$reservation->public_id) }}">Refresh Status</a><a class="btn btn-tan" href="{{ route('messages.create',['room'=>$reservation->room_id]) }}">Message Owner</a></div>
@if($reservation->status==='pending')<form method="POST" action="{{ route('reservations.cancel',$reservation->public_id) }}" onsubmit="return confirm('Cancel this reservation? Contact the owner separately about any payment already sent.');">@csrf<button class="btn btn-outline" type="submit">Cancel Reservation</button></form>@endif
</section></div>@endsection
