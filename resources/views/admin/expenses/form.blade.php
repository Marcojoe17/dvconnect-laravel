@extends('layouts.admin')
@section('title','Record Expense')
@section('content')
@include('components.back-button',['href'=>route('admin.expenses.index'),'label'=>'Back to Utilities & Expenses'])
<h1>Record Expense</h1>
<section class="card admin-form"><form method="POST" action="{{ route('admin.expenses.store') }}" data-free-expense>@csrf
<div class="form-grid"><div class="field"><label for="expense_type">Expense Type</label><input id="expense_type" name="expense_type" type="text" list="expense_suggestions" maxlength="120" value="{{ old('expense_type',$selectedType) }}" placeholder="e.g. Cleaning supplies, paint, repair materials" required data-free-expense-type><datalist id="expense_suggestions"><option value="Water & Electricity"><option value="Water"><option value="Electricity"><option value="Repairs"><option value="Maintenance"><option value="Supplies"></datalist><small class="field-help">Type the actual kind of expense or item purchased.</small></div>
<div class="field"><label for="incurred_on">Expense Date</label><input id="incurred_on" name="incurred_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('incurred_on',today()->toDateString()) }}" required></div>
<div class="field"><label for="amount">Amount (₱)</label><input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" value="{{ old('amount') }}" required data-free-expense-amount></div>
<div class="field full"><label for="description">Description / Items Bought</label><input id="description" name="description" maxlength="190" value="{{ old('description') }}" required></div>
<div class="field full"><label for="note">Notes (optional)</label><textarea id="note" name="note" maxlength="2000">{{ old('note') }}</textarea></div></div>
<div class="form-grid" data-free-expense-utilities><div class="field"><label for="water_amount">Water (₱)</label><input id="water_amount" name="water_amount" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('water_amount','0.00') }}" data-free-expense-water></div><div class="field"><label for="electricity_amount">Electricity (₱)</label><input id="electricity_amount" name="electricity_amount" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('electricity_amount','0.00') }}" data-free-expense-electricity></div></div>
<div class="card-actions"><button class="btn btn-primary" type="submit">Save Expense</button><a class="btn btn-outline" href="{{ route('admin.expenses.index') }}">Cancel</a></div>
</form></section>
@endsection
