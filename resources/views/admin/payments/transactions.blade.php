@extends('layouts.admin')
@section('title', 'Online Payment Transactions')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<div class="page-heading"><h1>Online Payment Transactions</h1><a class="btn btn-tan" href="{{ route('admin.payments.record') }}">Record Cash Payment</a></div><p class="muted">Review online payment submissions and receipts before confirming funds received.</p>
@include('admin.payments._table')
{{ $payments->links('tenant._pagination') }}
@endsection
