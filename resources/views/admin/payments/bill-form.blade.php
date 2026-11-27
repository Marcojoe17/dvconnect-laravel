@extends('layouts.admin')
@section('title', 'Issue Bill')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<h1>Issue Tenant Bill</h1><p>For shared water and electricity, <a href="{{ route('admin.utilities.create') }}">issue a combined unit utilities bill</a>.</p>
<section class="card admin-form"><form method="POST" action="{{ route('admin.bills.store') }}">@csrf
<div class="field"><label for="tenancy_id">Tenant / Room</label><select id="tenancy_id" name="tenancy_id" required><option value="">Choose an active tenancy</option>@foreach($tenancies as $tenancy)<option value="{{ $tenancy->id }}" @selected((int)old('tenancy_id') === $tenancy->id)>{{ $tenancy->user->name }} · {{ $tenancy->room->name }} · Rent ₱{{ number_format($tenancy->monthly_rent_cents / 100, 2) }}</option>@endforeach</select></div>
<div class="form-grid"><div class="field"><label for="type">Bill Type</label><select id="type" name="type">@foreach(['rent', 'deposit', 'other'] as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div><div class="field"><label for="period">Billing Month</label><input id="period" name="period" type="month" value="{{ old('period', today()->format('Y-m')) }}" required></div><div class="field full"><label for="title">Bill Title</label><input id="title" name="title" type="text" maxlength="190" value="{{ old('title') }}" placeholder="Monthly Rent" required></div><div class="field"><label for="amount">Amount Due (₱)</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" max="99999999.99" value="{{ old('amount') }}" required></div><div class="field"><label for="due_date">Due Date</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" required></div></div>
<div class="card-actions"><button class="btn btn-primary" type="submit">Issue Bill</button><a class="btn btn-outline" href="{{ route('admin.payments.index') }}">Cancel</a></div>
</form></section>
@endsection
