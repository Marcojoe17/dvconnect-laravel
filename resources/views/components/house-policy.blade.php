<section class="house-policy card" aria-label="Downpayment and unit rules">
<h2>Before You Reserve</h2>
@if(isset($reservation) && $reservation->security_deposit_cents!==null && $reservation->rent_advance_cents!==null)
<p><strong>Downpayment: ₱{{ number_format($reservation->downpayment_cents/100,2) }}</strong> = ₱{{ number_format($reservation->security_deposit_cents/100,2) }} security/maintenance deposit + ₱{{ number_format($reservation->rent_advance_cents/100,2) }} rent advance.</p>
@elseif(isset($reservation))
<p>This reservation keeps the downpayment amount agreed when it was created: <strong>₱{{ number_format($reservation->downpayment_cents/100,2) }}</strong>.</p>
@elseif(isset($policyRoom))
<p><strong>Downpayment: ₱{{ number_format($policyRoom->downpayment_cents/100,2) }}</strong> = one month security/maintenance deposit + one month rent advance, based on this unit’s monthly rent.</p>
@else<p>{{ \App\Support\HousePolicy::DEPOSIT }}</p>@endif
<ul><li>The security/maintenance deposit includes future maintenance expenses.</li><li>{{ \App\Support\HousePolicy::ADVANCE }}</li><li>{{ \App\Support\HousePolicy::VISITORS }}</li><li>{{ \App\Support\HousePolicy::KEYS }}</li></ul>
</section>
