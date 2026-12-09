@extends('layouts.admin')
@section('title', 'Tenant Accounts & Setup Emails')
@section('content')@include('components.back-button',['href'=>route('admin.reservations.show',$reservation),'label'=>'Back to Reservation Details'])
<h1>Tenant Accounts &amp; Setup Emails</h1><section class="card portal-form"><p class="badge badge-ok">Downpayment confirmed</p><p>Reserved Unit: <strong>{{ $reservation->room->name }}</strong> · {{ $reservation->occupant_count??1 }} {{ ($reservation->occupant_count??1)===1?'person':'people' }}</p>
<p>Confirming the downpayment automatically creates each tenant account and assigns the reserved unit. Emailing the setup link is a separate step; each tenant chooses their own password. The total monthly rent is divided among the group, not charged in full to each person.</p>
@if($reservation->members->isEmpty())
<div class="field"><label for="applicant_name">Full Name</label><input id="applicant_name" value="{{ $reservation->full_name }}" readonly></div><div class="field"><label for="applicant_email">Email</label><input id="applicant_email" value="{{ $reservation->email }}" readonly></div>
@else
<div class="member-summary">@foreach($reservation->members as $member)
<article><h2>Person {{ $member->position }} <span class="person-role">{{ $member->position===1?'Primary Applicant':'Group Member' }}</span></h2>
<div class="field"><label for="member_{{ $member->id }}_name">Full Name</label><input id="member_{{ $member->id }}_name" value="{{ $member->full_name }}" readonly></div><div class="field"><label for="member_{{ $member->id }}_email">Email</label><input id="member_{{ $member->id }}_email" value="{{ $member->email }}" readonly></div>
@php($share=$member->tenancy?->monthly_rent_cents ?? (intdiv($reservation->room->price*100,$reservation->occupant_count)+($loop->index < ($reservation->room->price*100)%$reservation->occupant_count ? 1 : 0)))
@if($member->tenancy)<p><strong>Unit assigned automatically:</strong> {{ $member->tenancy->room->name }} · Move-in {{ $member->tenancy->move_in_date->format('M j, Y') }}</p><a class="btn btn-outline" href="{{ route('admin.tenants.show',$member->tenant_id) }}">View Tenant</a>@endif
<p>Monthly Rent Share: <strong>₱{{ number_format($share/100,2) }}</strong></p>
@if($member->tenant_id && !$member->tenant->account_setup_pending)<p class="badge badge-ok">Account setup complete</p>
@elseif($member->invitation?->sent_at)<p class="muted">Setup email sent: {{ $member->invitation->sent_at->format('M j, Y g:i a') }}</p><form method="POST" action="{{ route('admin.reservations.provision',$reservation) }}">@csrf<input type="hidden" name="resend_member" value="{{ $member->id }}"><button class="btn btn-outline" type="submit">Resend this Person’s Setup Email</button></form>
@else<p class="muted">{{ $member->tenant_id?'Account created · Email not sent yet':'Account not created yet' }}</p>@endif
</article>@endforeach</div>
@endif
@if($reservation->members->isEmpty() || $reservation->members->contains(fn($m)=>!$m->tenant_id || $m->tenant->account_setup_pending))
<form method="POST" action="{{ route('admin.reservations.provision',$reservation) }}">@csrf<button class="btn btn-primary" type="submit">Email Account Setup Link</button></form><p class="muted">One setup email is addressed to each person’s own email. Retrying a group sends only missing or expired invitations; successful links remain valid. SMTP is still required.</p>
@else<div class="alert alert-ok">All tenant accounts have completed setup.</div>@endif
</section>@endsection
