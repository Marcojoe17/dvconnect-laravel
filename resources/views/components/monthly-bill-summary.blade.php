@if($bill->type === 'combined')
@php($details = $bill->billing_details ?? [])
<section class="monthly-invoice-breakdown">
<h2>Monthly Bill Breakdown</h2>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th scope="col">Description</th><th scope="col">Amount</th></tr></thead><tbody>
<tr><td>{{ ($details['rental_basis']??'')==='occupied_days_v1' ? 'Rent for Occupied Days' : 'Monthly Rent' }}</td><td>₱{{ number_format($bill->rental_cents/100,2) }}</td></tr>
<tr><td>Recorded Rent Advance Applied</td><td>−₱{{ number_format($bill->advance_cents/100,2) }}</td></tr>
<tr><td>Rental Balance Before New Payments</td><td>₱{{ number_format(($bill->rental_cents-$bill->advance_cents)/100,2) }}</td></tr>
<tr><td>Electricity · Tenant Share</td><td>₱{{ number_format($bill->electricity_cents/100,2) }}</td></tr>
<tr><td>Water · Tenant Share</td><td>₱{{ number_format($bill->water_cents/100,2) }}</td></tr>
<tr class="bill-grand-total"><th scope="row">Total Amount Due at Issue</th><td>₱{{ number_format($bill->amount_cents/100,2) }}</td></tr>
</tbody></table></div>
@if(($details['rental_basis']??'')==='occupied_days_v1' && isset($details['rental_proration']))
@php($proration=$details['rental_proration'])
<p class="field-help">Rent coverage: {{ $proration['from'] }} to {{ $proration['to'] }} · {{ $proration['occupied_days'] }} of {{ $proration['month_days'] }} calendar days. Normal monthly share: ₱{{ number_format($proration['monthly_share_cents']/100,2) }}. The rent shown above is prorated for the occupied days.</p>
@endif
@if(($details['allocation_basis']??'')==='occupied_days_v1')
<p class="field-help">Utility coverage: {{ $details['utility_from'] }} to {{ $details['utility_to'] }}. Your share uses {{ $details['utility_days'] }} occupied day(s), starting no earlier than your move-in date. Shared unit charges are allocated in proportion to occupied days.</p>
@else
<p class="field-help">Unit utilities were shared among {{ $details['tenant_count'] ?? 1 }} billable {{ ($details['tenant_count'] ?? 1) === 1 ? 'tenant' : 'tenants' }} when the unit readings were saved. The sharing roster and centavo rounding are kept with the bill.</p>
@endif
<details class="meter-reading-details"><summary>View Unit Readings & Rates</summary>
@foreach(['electricity'=>'Electricity','water'=>'Water'] as $key=>$label)
@if(isset($details[$key]))<div><h3>{{ $label }}</h3><p>{{ $details[$key]['present'] }} − {{ $details[$key]['previous'] }} = {{ number_format($details[$key]['consumption_milli']/1000,3) }} {{ $key==='electricity'?'kWh':'m³' }} × ₱{{ $details[$key]['rate'] }} = <strong>₱{{ number_format($details[$key]['amount_cents']/100,2) }} for the whole unit</strong>.</p></div>@endif
@endforeach
</details>
<p class="field-help">The advance shown above was received and recorded earlier. Under the current policy, new advance deductions apply only in a confirmed final rental month. Applying credit does not record another cash payment. New confirmed payments settle the remaining rent first, then utilities.</p>
</section>
@elseif($bill->type === 'rent_advance')
<p class="assignment-notice">This is a rent advance receipt. Available credit is applied separately when the confirmed final-month bill is issued. It is not a reservation downpayment or damages deposit.</p>
@endif
