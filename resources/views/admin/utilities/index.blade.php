@extends('layouts.admin')
@section('title','Unit Utilities')
@section('content')
<div class="page-heading"><h1>Water &amp; Electricity</h1><a class="btn btn-primary" href="{{ route('admin.utilities.create') }}">Issue Unit Utilities</a></div><p>One combined bill per active tenant. These are tenant charges; record the owner’s actual utility expense separately in Utilities &amp; Expenses.</p>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Month</th><th>Water</th><th>Electricity</th><th>Total</th><th>Tenants</th><th>Action</th></tr></thead><tbody>@forelse($charges as $charge)<tr><td>{{ $charge->room->name }}</td><td>{{ $charge->period->format('M Y') }}</td><td>₱{{ number_format($charge->water_cents/100,2) }}</td><td>₱{{ number_format($charge->electricity_cents/100,2) }}</td><td>₱{{ number_format($charge->total_cents/100,2) }}</td><td>{{ $charge->tenant_count }}</td><td><a href="{{ route('admin.payments.index',['room'=>$charge->room_id]) }}">View Bills</a></td></tr>@empty<tr><td colspan="7">No unit utilities issued yet.</td></tr>@endforelse</tbody></table></div>{{ $charges->links('tenant._pagination') }}
@endsection
