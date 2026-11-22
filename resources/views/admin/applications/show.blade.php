@extends('layouts.admin')
@section('title', 'Application Details')

@section('content')
@include('components.back-button', ['href' => route('admin.applications.index'), 'label' => 'Back to Reservation Management'])
<h1>{{ $application->status === 'approved' ? 'Application Approved' : 'Application · '.$application->full_name }}</h1>
<section class="card admin-form"><dl class="detail-grid">
<div><dt>Full Name</dt><dd>{{ $application->full_name }}</dd></div><div><dt>Email Address</dt><dd>{{ $application->email }}</dd></div>
<div><dt>Contact Number</dt><dd>{{ $application->contact_number }}</dd></div><div><dt>Room Applied</dt><dd>{{ $application->room->name }} · {{ $application->room->type_label }}</dd></div>
<div><dt>Move-in Date</dt><dd>{{ $application->move_in_date->format('M j, Y') }}</dd></div><div><dt>Emergency Contact</dt><dd>{{ $application->emergency_contact }}</dd></div>
<div><dt>Date Applied</dt><dd>{{ $application->created_at->format('M j, Y') }}</dd></div><div><dt>Status</dt><dd>@include('tenant._badge', ['status' => $application->status])</dd></div>
<div><dt>Identity Status</dt><dd>{{ $application->identity_verified_at ? 'Verified' : 'Not yet verified' }}</dd></div></dl>
@if($application->message)<p class="preserve-lines">{{ $application->message }}</p>@endif
<div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.applications.identity', $application) }}">Download Submitted ID</a>
@if(! $application->identity_verified_at)<form method="POST" action="{{ route('admin.applications.verify', $application) }}">@csrf<button class="btn btn-primary" type="submit">Verify Identity</button></form>@endif
@if($application->status === 'pending')<form method="POST" action="{{ route('admin.applications.review', $application) }}">@csrf<button class="btn btn-tan" name="decision" value="approved" type="submit">Approve</button> <button class="btn btn-outline" name="decision" value="declined" type="submit">Reject</button></form>@endif
<a class="btn btn-outline" href="mailto:{{ $application->email }}">Contact Applicant</a></div>
@if($application->status === 'approved')<div class="toolbar section-heading">@if(! $occupancy)<a class="btn btn-tan" href="{{ route('admin.tenants.assign', ['application' => $application->id]) }}">Record Approved Occupancy</a>@else<span class="muted">Occupancy recorded · {{ ucfirst($occupancy->occupancy_status) }}</span>@endif<a class="btn btn-outline" href="{{ route('admin.tenants.show', $application->user_id) }}">View Tenant Account</a><form method="POST" action="{{ route('admin.tenants.invite', $application->user_id) }}">@csrf<button class="btn btn-primary" type="submit">Send Account Setup Link</button></form></div><p class="muted small">This applicant already has a sign-up account. Record their occupancy to connect the account to a room.</p>@endif
</section>
@endsection
