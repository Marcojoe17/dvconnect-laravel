@extends('layouts.admin')
@section('title', 'Payment History')

@section('content')
@include('components.back-button', ['href' => route('admin.payments.index'), 'label' => 'Back to Rental Payments'])
<div class="page-heading"><h1>Payment History</h1><a class="btn btn-tan" href="{{ route('admin.payments.record') }}">Record Cash Payment</a></div><p class="muted">All payment submissions, including confirmed, pending and rejected records.</p>
@include('admin.payments._table')
{{ $payments->links('tenant._pagination') }}
@endsection
