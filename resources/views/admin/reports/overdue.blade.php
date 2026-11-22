@extends('layouts.admin')
@section('title', 'Unpaid / Overdue Payments Report')

@section('content')
@include('components.back-button', ['href' => route('admin.reports.index', ['year' => $year]), 'label' => 'Back to Reports'])
<h1>Unpaid / Overdue Payments Report</h1>@include('admin.reports._nav')
<p class="muted">Unpaid bills from the selected billing year. Payments awaiting verification remain outstanding until confirmed.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Tenant</th><th>Unit</th><th>Bill</th><th>Due Date</th><th>Balance</th><th>Status</th></tr></thead><tbody>@forelse($unpaid as $bill)<tr><td>{{ $bill->tenancy->user->name }}</td><td>{{ $bill->tenancy->room->name }}</td><td><a href="{{ route('admin.bills.show', $bill) }}">{{ $bill->title }}</a></td><td>{{ $bill->due_date->format('M j, Y') }}</td><td>₱{{ number_format($bill->balance_cents / 100, 2) }}</td><td>@include('tenant._badge', ['status' => $bill->status])</td></tr>@empty<tr><td colspan="6" class="muted">No unpaid bills for this billing year.</td></tr>@endforelse</tbody></table></div>
@endsection
