@extends('layouts.admin')
@section('title', 'Issue Tenant Bill')
@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Payments'])
<div class="page-heading"><div><h1>Issue Tenant Bill</h1><p class="page-intro">Choose a unit to issue itemized rent, water and electricity bills to all its billable tenants at once.</p></div><a class="btn btn-outline" href="{{ route('admin.bills.create', ['kind'=>'other']) }}">Deposit / Other Bill</a></div>
<section class="card admin-form combined-bill-card">
<form method="POST" action="{{ route('admin.bills.store') }}" data-unit-bill data-context-url="{{ route('admin.bills.monthly-context') }}" data-restored="{{ old('room_id') ? 'true' : 'false' }}">@csrf
<input type="hidden" name="type" value="combined">
<div class="form-grid">
<div class="field"><label for="room_id">Unit</label><select id="room_id" name="room_id" required data-bill-unit><option value="">Choose a unit</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)old('room_id',request('room_id'))===$room->id)>{{ $room->name }}{{ $room->is_commercial ? ' · Commercial Space' : '' }}</option>@endforeach</select></div>
<div class="field"><label for="period">Billing Month</label><input id="period" name="period" type="month" value="{{ old('period', request('period',today()->format('Y-m'))) }}" required data-bill-period></div>
</div>
<div class="bill-context" data-bill-context role="status" aria-live="polite">Choose the unit and billing month. Bills and notifications will be created for its tenants together.</div>
<p><a data-bill-existing href="#" hidden>View Issued Bills</a> <button class="btn btn-outline" data-bill-retry type="button" hidden>Retry Loading Billing Details</button></p>
<section class="billing-step" aria-labelledby="rental-heading"><h2 id="rental-heading"><span class="billing-step-number">1</span> Rental Fee</h2>
<div class="form-grid"><div class="field"><label for="monthly_rent">Total Monthly Rent for Unit (₱)</label><input id="monthly_rent" name="monthly_rent" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('monthly_rent') }}" required data-bill-rent></div>
<div class="field"><label for="advance_deduction">Last-Month Advance to Apply (₱)</label><input id="advance_deduction" type="text" value="0.00" readonly data-bill-advance aria-describedby="advance-available"><small id="advance-available" class="field-help">Automatically applied only to eligible tenants with a confirmed move-out date in this billing month. <strong data-bill-available>Choose a unit</strong>.</small></div></div>
<p class="calculation-summary">Prorated Rental Balance for New Bills: <strong data-bill-rental-balance>—</strong></p>
<p class="field-help" data-rental-days></p><p class="billing-policy-note">Advance is reserved for the confirmed final rental month. Set the move-out date in Tenant Management before issuing the final bill; if the credit covers rent in full, only utilities remain payable.</p><p class="field-help"><a data-bill-advance-link href="#" hidden>Record Rent Advance Already Received</a></p>
</section>
<section class="billing-step"><h2>Utility Coverage Dates</h2><p class="field-help">Enter the dates covered by the actual water and electricity readings. Shared utilities are divided in proportion to each tenant’s occupied days, starting on their move-in date and ending on their move-out date.</p><div class="form-grid"><div class="field"><label for="utility_from">Coverage Start</label><input id="utility_from" name="utility_from" type="date" value="{{ old('utility_from') }}" required data-utility-from></div><div class="field"><label for="utility_to">Coverage End</label><input id="utility_to" name="utility_to" type="date" value="{{ old('utility_to') }}" required data-utility-to></div></div><p class="field-help" data-utility-days></p></section>
@foreach(['electricity'=>['2','Electricity','kWh'],'water'=>['3','Water','m³']] as $key=>[$number,$label,$unit])
<section class="billing-step" aria-labelledby="{{ $key }}-heading"><h2 id="{{ $key }}-heading"><span class="billing-step-number">{{ $number }}</span> {{ $label }}</h2>
<div class="form-grid"><div class="field"><label for="{{ $key }}_previous">Previous Reading ({{ $unit }})</label><input id="{{ $key }}_previous" name="{{ $key }}_previous" type="number" min="0" max="9999999.999" step="0.001" value="{{ old($key.'_previous','0') }}" required data-meter="{{ $key }}-previous"></div>
<div class="field"><label for="{{ $key }}_present">Present Reading ({{ $unit }})</label><input id="{{ $key }}_present" name="{{ $key }}_present" type="number" min="0" max="9999999.999" step="0.001" value="{{ old($key.'_present') }}" required data-meter="{{ $key }}-present"></div>
<div class="field"><label for="{{ $key }}_rate">Rate per {{ $unit }} (₱)</label><input id="{{ $key }}_rate" name="{{ $key }}_rate" type="number" min="0" max="9999.9999" step="0.0001" value="{{ old($key.'_rate') }}" required data-meter="{{ $key }}-rate"><small class="field-help">Use the applicable rate from the actual utility bill.</small></div>
<div class="field meter-total"><span class="field-label">{{ $label }} Total for Unit</span><output data-meter-total="{{ $key }}">—</output><small class="field-help">Total for new tenant bills: <strong data-meter-share="{{ $key }}">—</strong></small></div></div>
<p class="meter-consumption">Consumption: <strong data-meter-consumption="{{ $key }}">—</strong> {{ $unit }}</p>
</section>
@endforeach
<section class="billing-step billing-summary" aria-labelledby="summary-heading"><h2 id="summary-heading"><span class="billing-step-number">4</span> Billing Summary</h2>
<p class="field-help" data-bill-sharing>Rent is prorated from each tenant’s actual move-in date. Utilities use occupied days within the actual coverage dates. Every newly billed tenant receives a notification.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th scope="col">Description</th><th scope="col">Amount</th></tr></thead><tbody>
<tr><td>Rental Balance</td><td data-summary="rent">—</td></tr><tr><td>Electricity · New Bills</td><td data-summary="electricity">—</td></tr><tr><td>Water · New Bills</td><td data-summary="water">—</td></tr>
<tr class="bill-grand-total"><th scope="row">Total Amount Due</th><td data-summary="total" aria-live="polite">—</td></tr></tbody></table></div>
<p class="bill-calculation-error" data-bill-calculation-error role="status"></p>
<div class="field"><label for="due_date">Due Date</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" required></div>
<button class="btn btn-primary bill-issue-button" type="submit" data-bill-issue>Calculate and Issue Unit Bills</button>
<p class="field-help">The saved bill uses verified calculations. Payments settle remaining rent first, then utilities. Each recipient receives one bill per month. Existing bills are skipped and kept unchanged.</p>
</section>
</form></section>
@endsection
