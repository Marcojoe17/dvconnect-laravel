@extends('layouts.admin')
@section('title', 'Record Expense')

@section('content')
@include('components.back-button', ['href' => route('admin.expenses.index'), 'label' => 'Back to Utilities & Expenses'])
<h1>Record Expense</h1>
<section class="card admin-form"><form method="POST" action="{{ route('admin.expenses.store') }}">@csrf
<div class="form-grid"><div class="field"><label for="type">Expense Type</label><select id="type" name="type">@foreach(\App\Models\Expense::TYPES as $type => $label)<option value="{{ $type }}" @selected(old('type', $selectedType) === $type)>{{ $label }}</option>@endforeach</select></div><div class="field"><label for="billing_month">Billing Month</label><input id="billing_month" name="billing_month" type="month" value="{{ old('billing_month', today()->format('Y-m')) }}" required></div><div class="field"><label for="amount">Amount (₱)</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" max="99999999.99" value="{{ old('amount') }}" required></div><div class="field"><label for="incurred_on">Expense Date</label><input id="incurred_on" name="incurred_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('incurred_on', today()->toDateString()) }}" required></div><div class="field full"><label for="description">Description</label><input id="description" name="description" type="text" maxlength="190" value="{{ old('description') }}" required></div><div class="field full"><label for="note">Notes (optional)</label><textarea id="note" name="note" maxlength="2000">{{ old('note') }}</textarea></div></div>
<div class="card-actions"><button class="btn btn-primary" type="submit">Save Expense</button><a class="btn btn-outline" href="{{ route('admin.expenses.index') }}">Cancel</a></div></form></section>
@endsection
