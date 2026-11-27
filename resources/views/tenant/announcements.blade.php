@extends('layouts.tenant')
@section('title', 'Announcements')

@section('content')
<h1>Announcements</h1>
<div class="announcement-grid">
    <section class="card"><h2>Unit-Wide Announcements</h2>
        @forelse($announcements as $announcement)<article class="announcement notice-card"><h3>{{ $announcement->title }}</h3><p class="preserve-lines">{{ $announcement->body }}</p>@if($announcement->bill_types)<p class="small">Bills: @foreach($announcement->bill_types as $type)<a href="{{ route('tenant.payments.index', ['type' => $type]) }}">{{ ucfirst($type) }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach</p>@endif<time class="muted small" datetime="{{ $announcement->published_at->toIso8601String() }}">{{ $announcement->published_at->format('M j, Y') }}</time></article>
        @empty<p class="muted">No announcements at the moment.</p>@endforelse
        {{ $announcements->links('tenant._pagination') }}
    </section>
    <section class="card"><h2>Rent and Utilities Bills</h2>
        <p class="muted small">Bills assigned to your unit and account.</p>
        <div class="table-scroll"><table class="tenant-table"><thead><tr><th>Bill</th><th>Total</th><th>Due</th></tr></thead>
        <tbody>@forelse($bills as $bill)<tr><td><a href="{{ route('tenant.payments.show', $bill) }}">{{ $bill->title }}</a></td><td>₱{{ number_format($bill->amount_cents / 100, 2) }}</td><td>{{ $bill->due_date->format('m/d/Y') }}</td></tr>@empty<tr><td colspan="3" class="muted">No bills available.</td></tr>@endforelse</tbody></table></div>
    </section>
</div>
@endsection
