@extends('layouts.admin')
@section('title', 'Tenant Details')

@section('content')
@include('components.back-button', ['href' => route('admin.tenants.index'), 'label' => 'Back to Tenant Management'])
<div class="page-heading"><h1>{{ $tenant->name }}</h1></div>
<section class="card admin-form"><dl class="detail-grid"><div><dt>Email</dt><dd>{{ $tenant->email }}</dd></div><div><dt>Contact</dt><dd>{{ $tenant->contact_number ?? '—' }}</dd></div><div><dt>Emergency Contact</dt><dd>{{ $tenant->emergency_contact ?? '—' }}</dd></div></dl>
@php($openAssignment = $tenancies->first(fn ($item) => in_array($item->occupancy_status, ['active', 'scheduled'])))
@if($openAssignment)
<div class="assignment-notice"><strong>{{ $openAssignment->occupancy_status === 'scheduled' ? 'Move-in already scheduled' : 'Tenant already assigned' }}</strong><p>{{ $openAssignment->room->name }} · Move-in {{ $openAssignment->move_in_date->format('M j, Y') }}. This unit assignment is already recorded. Review its details below.</p><a href="#assignment-history">View existing assignment ↓</a></div>
@endif
<div class="toolbar"><a class="btn btn-outline" href="{{ route('admin.payments.index', ['tenant' => $tenant->id]) }}">View Payments</a><form method="POST" action="{{ route('admin.tenants.invite', $tenant) }}">@csrf<button class="btn btn-outline" type="submit">Email Account Setup Link</button></form></div>
</section><h2 class="section-heading" id="assignment-history">Unit Assignment History</h2>
<div class="table-scroll"><table class="tenant-table"><thead><tr><th>Unit</th><th>Move-in</th><th>End Date</th><th>Agreed Rent</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($tenancies as $tenancy)<tr><td><a href="{{ route('admin.rooms.show', $tenancy->room_id) }}">{{ $tenancy->room->name }}</a></td><td>{{ $tenancy->move_in_date->format('M j, Y') }}</td><td>{{ $tenancy->end_date?->format('M j, Y') ?? '—' }}</td><td>₱{{ number_format($tenancy->monthly_rent_cents / 100, 2) }}</td><td>@include('tenant._badge', ['status' => $tenancy->occupancy_status])</td><td>@if(in_array($tenancy->occupancy_status, ['active', 'scheduled']))<details class="move-out-panel"><summary>Set Move-out Date</summary><form method="POST" action="{{ route('admin.tenancies.move-out',$tenancy) }}">@csrf @method('PATCH')<label for="moveout_{{ $tenancy->id }}">Confirmed Move-out Date</label><input id="moveout_{{ $tenancy->id }}" name="end_date" type="date" min="{{ max(today()->toDateString(),$tenancy->move_in_date->toDateString()) }}" value="{{ $tenancy->end_date?->toDateString() }}" required><button class="btn btn-outline" type="submit">Save Move-out Date</button><p class="field-help">Rent advance is applied only in this final rental month. Save the date before issuing that month’s unit bill.</p></form></details><form method="POST" action="{{ route('admin.tenancies.end', $tenancy) }}" onsubmit="return confirm('End or cancel this unit assignment? Check the unit and move-in date first. Existing bills and payments will be kept.');">@csrf<button class="link-button" type="submit">{{ $tenancy->occupancy_status === 'scheduled' ? 'Cancel Assignment' : 'End Occupancy' }}</button></form>@else — @endif</td></tr>@empty<tr><td colspan="6" class="muted">No unit assignment yet.</td></tr>@endforelse
</tbody></table></div>
@endsection
