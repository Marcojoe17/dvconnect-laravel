@extends('layouts.admin')
@section('title','Record Rent Advance')
@section('content')
@include('components.back-button',['href'=>route('admin.bills.create',['room_id'=>$roomId,'period'=>$period]),'label'=>'Back to Issue Tenant Bill'])
<h1>Record Rent Advance</h1><p>Choose the tenant whose advance money was actually received. This creates a receipt and credit for that assignment; it is separate from issuing bills to a whole unit.</p>
<section class="card admin-form"><form method="GET" action="{{ route('admin.rent-advances.create') }}"><input type="hidden" name="period" value="{{ $period }}"><div class="field"><label for="advance_tenancy">Tenant Account</label><select id="advance_tenancy" name="tenancy_id" required><option value="">Choose a tenant account</option>@foreach($tenancies as $tenancy)<option value="{{ $tenancy->id }}">{{ $tenancy->user->name }} · {{ $tenancy->room->name }}</option>@endforeach</select></div><button class="btn btn-primary" type="submit">Continue to Advance Receipt</button></form></section>
@endsection
