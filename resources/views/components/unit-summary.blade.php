<div class="unit-summary"><p class="slot-count"><strong>Available slots: {{ $room->available_slots }}/{{ $room->capacity }}</strong></p>
@php($utility=$room->latest_utility)
@if($utility)<p><strong>Additional payment · Water &amp; Electricity</strong><br>₱{{ number_format($utility->total_cents/100,2) }} total for {{ $utility->period->format('M Y') }} · split among {{ $utility->tenant_count }} active tenants.<br><small>Water ₱{{ number_format($utility->water_cents/100,2) }} + Electricity ₱{{ number_format($utility->electricity_cents/100,2) }}. Your issued bill shows your exact share.</small></p>
@else<p class="muted">Additional payment: water &amp; electricity based on actual consumption. Amounts have not been recorded yet.</p>@endif</div>
