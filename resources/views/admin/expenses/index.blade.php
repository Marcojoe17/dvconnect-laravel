@extends('layouts.admin')
@section('title', 'Utilities & Expenses')

@section('content')
<div class="page-heading"><h1>Utilities & Expenses</h1><div class="toolbar"><a class="btn btn-primary" href="{{ route('admin.expenses.create', ['type' => 'water']) }}">Record Water Bill</a><a class="btn btn-primary" href="{{ route('admin.expenses.create', ['type' => 'electricity']) }}">Record Electricity Bill</a><a class="btn btn-tan" href="{{ route('admin.expenses.create') }}">Record Other Expense</a></div></div>
<div class="toolbar section-bottom"><a href="{{ route('admin.expenses.index') }}">All expenses</a>@foreach(\App\Models\Expense::TYPES as $key => $label)<a href="{{ route('admin.expenses.index', ['type' => $key]) }}">{{ $label }}</a>@endforeach</div>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Date</th><th>Type</th><th>Billing Month</th><th>Description</th><th>Amount</th></tr></thead><tbody>
@forelse($expenses as $expense)<tr><td>{{ $expense->incurred_on->format('M j, Y') }}</td><td>{{ \App\Models\Expense::TYPES[$expense->type] ?? $expense->type }}</td><td>{{ $expense->billing_month->format('M Y') }}</td><td>{{ $expense->description }}@if($expense->note)<span class="cell-note">{{ $expense->note }}</span>@endif</td><td>₱{{ number_format($expense->amount_cents / 100, 2) }}</td></tr>@empty<tr><td colspan="5" class="muted">No expenses recorded yet.</td></tr>@endforelse
</tbody></table></div>{{ $expenses->links('tenant._pagination') }}
@endsection
