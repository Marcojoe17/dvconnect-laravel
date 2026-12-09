@extends('layouts.admin')
@section('title', 'Record Payment')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<h1>Record Cash Payment</h1>
<section class="card admin-form">
<form class="filter-bar" method="GET" action="{{ route('admin.payments.record') }}"><div class="field"><label for="record_unit">1. Choose Unit Number</label><select id="record_unit" name="room_id" required><option value="">Choose a unit</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)$selectedRoom===$room->id)>{{ $room->name }}</option>@endforeach</select></div><button class="btn btn-outline" type="submit">Load Unit Bills</button></form>
@if($selectedRoom)
<form method="POST" action="{{ route('admin.payments.record.store') }}" data-cash-record>@csrf<input type="hidden" name="room_id" value="{{ $selectedRoom }}">
<div class="field"><label for="bill_id">2. Choose Tenant and Bill</label><select id="bill_id" name="bill_id" required data-cash-bill><option value="">Choose an unpaid bill for this unit</option>@foreach($bills as $bill)<option value="{{ $bill->id }}" data-balance="{{ number_format($bill->balance_cents/100,2,'.','') }}" @selected((int)old('bill_id', request('bill')) === $bill->id)>{{ $bill->tenancy->user->name }} · {{ $bill->title }} · Balance ₱{{ number_format($bill->balance_cents/100,2) }}</option>@endforeach</select></div>
@if($bills->isEmpty())<p class="muted">No unpaid bills are ready for cash recording in this unit.</p>@endif
<div class="form-grid"><div class="field"><label for="amount">Amount Received (₱)</label><input id="amount" type="number" name="amount" data-cash-amount step="0.01" min="0.01" max="99999999.99" value="{{ old('amount') }}" required><small class="muted">Selecting a bill fills its remaining balance. Change this only for a partial cash payment.</small></div><div class="field"><label for="paid_on">Date Paid</label><input id="paid_on" type="date" name="paid_on" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required></div>
<div class="field full"><label for="note">Payment Coverage / Notes</label><textarea id="note" name="note" maxlength="2000" placeholder="For a downpayment or deposit, state the agreed coverage, such as damages and maintenance, and any exclusions.">{{ old('note') }}</textarea><small class="muted">A coverage note is required for deposit bills. Recording cash confirms receipt immediately.</small></div></div>
<div class="card-actions"><button class="btn btn-primary" type="submit">Record Cash Payment</button><a class="btn btn-outline" href="{{ route('admin.payments.index') }}">Cancel</a></div></form>
@else<p class="muted">Choose the unit first to see only that unit’s tenant bills.</p>@endif
</section>
@endsection
