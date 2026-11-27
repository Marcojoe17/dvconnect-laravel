@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
<h1>Reports</h1><p>Annual overview of confirmed bill receipts and recorded expenses. Reservation downpayments are listed separately in Daily Collections.</p>@include('admin.reports._nav')
<div class="admin-stats"><div class="card stat"><span class="muted">Confirmed Bill Collections · {{ $year }}</span><strong>₱{{ number_format($income / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Outstanding Rent · {{ $year }} Bills</span><strong class="text-danger">₱{{ number_format($outstanding / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Total Expenses · {{ $year }}</span><strong>₱{{ number_format($expenses / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Collections Less Expenses</span><strong>₱{{ number_format($net / 100, 2) }}</strong></div></div>
<section class="card chart-card"><h2>Bill Collections vs. Expenses ({{ $year }})</h2><p class="muted small">Confirmed payments by payment date; expenses by expense date. Amounts in pesos.</p>
@php($maxValue = max(1, $rows->max('income'), $rows->max('expenses')))
<div class="chart-scroll"><div class="bar-chart" role="img" aria-label="Monthly income and expense chart; exact values are provided in the table below.">
@foreach($rows as $row)<div class="bar-column"><div class="bar-pair"><span class="income-bar" style="height: {{ 180 * $row['income'] / $maxValue }}px" title="Collections ₱{{ number_format($row['income'] / 100, 2) }}"></span><span class="expense-bar" style="height: {{ 180 * $row['expenses'] / $maxValue }}px" title="Expenses ₱{{ number_format($row['expenses'] / 100, 2) }}"></span></div><span class="small">{{ \Illuminate\Support\Str::before($row['label'], ' ') }}</span></div>@endforeach
</div></div><p class="chart-legend"><span><i class="income-key"></i>Collections</span><span><i class="expense-key"></i>Expenses</span></p>
</section>
<div class="table-scroll section-heading"><table class="tenant-table"><thead><tr><th>Month</th><th>Collections</th><th>Expenses</th><th>Net</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['label'] }}</td><td>₱{{ number_format($row['income'] / 100, 2) }}</td><td>₱{{ number_format($row['expenses'] / 100, 2) }}</td><td>₱{{ number_format(($row['income'] - $row['expenses']) / 100, 2) }}</td></tr>@endforeach</tbody></table></div>
@endsection
