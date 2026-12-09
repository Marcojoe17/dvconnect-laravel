@extends('layouts.admin')
@section('title','Utilities & Expenses')
@section('content')
<div class="page-heading"><h1>Utilities &amp; Expenses</h1><div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.utilities.index') }}">View Issued Bills</a><a class="btn btn-primary" href="{{ route('admin.expenses.create') }}">Record Expense</a></div></div>
<form class="filter-bar" method="GET" action="{{ route('admin.expenses.index') }}"><div><label for="expense_category">Expense Category</label><select id="expense_category" name="category"><option value="">All expenses</option>@foreach($categories as $label)<option value="{{ $label }}" @selected($category===$label)>{{ $label }}</option>@endforeach</select></div><button class="btn btn-outline" type="submit">Apply Filters</button><a href="{{ route('admin.expenses.index') }}">Clear</a></form>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Date</th><th>Expense Type</th><th>Description</th><th>Amount</th></tr></thead><tbody>
@forelse($expenses as $expense)<tr><td>{{ $expense->incurred_on->format('M j, Y') }}</td><td>{{ $expense->category_name }}</td><td>{{ $expense->description }}@if($expense->note)<span class="cell-note">{{ $expense->note }}</span>@endif</td><td>₱{{ number_format($expense->amount_cents/100,2) }}</td></tr>@empty<tr><td colspan="4">No expenses recorded yet.</td></tr>@endforelse
</tbody></table></div>{{ $expenses->links('tenant._pagination') }}
@endsection
