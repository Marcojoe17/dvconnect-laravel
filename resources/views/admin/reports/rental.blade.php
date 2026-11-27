@extends('layouts.admin')
@section('title', 'Rental Payment Report')

@section('content')
@include('components.back-button', ['href' => route('admin.reports.index', ['year' => $year]), 'label' => 'Back to Reports'])
<h1>Rental Payment Report</h1><p><a class="btn btn-primary" href="{{ route('admin.reports.collections',['kind'=>'rent','from'=>$year.'-01-01','to'=>$year.'-12-31']) }}">Generate Rental Receipts Report / CSV</a></p>@include('admin.reports._nav')
<div class="admin-stats"><div class="card stat"><span class="muted">Total Due</span><strong>₱{{ number_format($rentDue / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Total Collected</span><strong>₱{{ number_format($rentCollected / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Outstanding Rent</span><strong class="text-danger">₱{{ number_format($outstanding / 100, 2) }}</strong></div><div class="card stat"><span class="muted">Collection Rate</span><strong>{{ $rentDue ? round(100 * $rentCollected / $rentDue, 1) : 0 }}%</strong></div></div>
<p class="muted small">Rent bills grouped by billing month. Collections include all confirmed payments applied to those bills, even when paid in a different month. Pending receipts are excluded.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Month</th><th>Amount Due</th><th>Collected</th><th>Outstanding</th><th>Collection Rate</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['label'] }}</td><td>₱{{ number_format($row['due'] / 100, 2) }}</td><td>₱{{ number_format($row['collected'] / 100, 2) }}</td><td>₱{{ number_format($row['outstanding'] / 100, 2) }}</td><td>{{ $row['rate'] }}%</td></tr>@endforeach</tbody></table></div>
@endsection
