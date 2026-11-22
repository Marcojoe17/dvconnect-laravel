@extends('layouts.admin')
@section('title', 'Record Payment')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<h1>Record Cash Payment</h1>
<section class="card admin-form"><form method="POST" action="{{ route('admin.payments.record.store') }}">@csrf
<div class="field"><label for="bill_id">Tenant / Room / Bill</label><select id="bill_id" name="bill_id" required><option value="">Choose an unpaid bill</option>@foreach($bills as $bill)<option value="{{ $bill->id }}" @selected((int)old('bill_id', request('bill')) === $bill->id)>{{ $bill->tenancy->user->name }} · {{ $bill->tenancy->room->name }} · {{ $bill->title }} · Balance ₱{{ number_format($bill->balance_cents / 100, 2) }}</option>@endforeach</select></div>
<div class="form-grid"><div class="field"><label for="amount">Amount Received (₱)</label><input id="amount" type="number" name="amount" step="0.01" min="0.01" max="99999999.99" value="{{ old('amount') }}" required></div><div class="field"><label for="paid_on">Date Paid</label><input id="paid_on" type="date" name="paid_on" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required></div><div class="field full"><label for="reference_number">Receipt / Reference Number (optional)</label><input id="reference_number" type="text" name="reference_number" maxlength="100" value="{{ old('reference_number') }}"></div></div>
<label class="check section-heading"><input type="checkbox" name="received" value="1" required @checked(old('received'))> I have received this cash payment.</label>
<div class="card-actions"><button class="btn btn-primary" type="submit">Record Payment</button><a class="btn btn-outline" href="{{ route('admin.payments.index') }}">Cancel</a></div>
</form></section>
@endsection
