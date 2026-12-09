<div class="unit-summary"><p class="unit-downpayment">Downpayment: <strong>₱{{ number_format($room->downpayment_cents/100,2) }}</strong></p>@unless($room->is_commercial)<p class="slot-count"><strong>Available slots: {{ $room->available_slots }}/{{ $room->capacity }}</strong></p>@else<p class="slot-count"><strong>{{ $room->is_available ? 'Available for lease' : 'Leased / Reserved' }}</strong></p>@endunless
@if(!empty($guestView))
<p class="guest-billing-note">Rent, water and electricity charges start from your actual move-in date. You are not charged for consumption before your stay.</p>
@else
@php($utility=$room->latest_utility)
@if($utility)<p><strong>Additional payment · Water &amp; Electricity</strong><br>₱{{ number_format($utility->total_cents/100,2) }} total for {{ $utility->period->format('M Y') }} · split among {{ $utility->tenant_count }} active tenants.<br><small>Water ₱{{ number_format($utility->water_cents/100,2) }} + Electricity ₱{{ number_format($utility->electricity_cents/100,2) }}. Your issued bill shows your exact share.</small></p>
@else<p class="muted">Additional payment: water &amp; electricity based on actual consumption. Amounts have not been recorded yet.</p>@endif
@endif</div>
