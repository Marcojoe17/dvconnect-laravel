@extends('layouts.admin')
@section('title', 'Utilities & Expenses Report')

@section('content')
@include('components.back-button', ['href' => route('admin.reports.index', ['year' => $year]), 'label' => 'Back to Reports'])
<h1>Utilities & Expenses Report</h1>@include('admin.reports._nav')
<div class="admin-stats"><div class="card stat"><span class="muted">Total Expenses</span><strong>₱{{ number_format($expenses / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Water</span><strong>₱{{ number_format($water / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Electricity</span><strong>₱{{ number_format($electricity / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Other Expenses</span><strong>₱{{ number_format($other / 100, 2) }}</strong></div></div>
<p class="muted small">Owner expenses grouped by expense date. Tenant utility charges are separate bills and are not counted as owner expenses.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Month</th><th>Water</th><th>Electricity</th><th>Other</th><th>Total</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['label'] }}</td><td>₱{{ number_format($row['water'] / 100, 2) }}</td><td>₱{{ number_format($row['electricity'] / 100, 2) }}</td><td>₱{{ number_format($row['other'] / 100, 2) }}</td><td>₱{{ number_format($row['expenses'] / 100, 2) }}</td></tr>@endforeach</tbody></table></div>
@endsection
