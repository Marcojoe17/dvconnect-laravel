@extends('layouts.tenant')
@section('title', 'Submit Payment')

@section('content')
@include('components.back-button', ['href' => route('tenant.payments.method', $bill), 'label' => 'Back to Payment Method'])

<h1>{{ $method === 'Cash' ? 'Submit Cash Payment Details' : 'Submit Online Payment' }}</h1>
<section class="card portal-form">
    @if($bill->balance_cents > 0 && ! $bill->has_pending)
    <p class="muted">{{ $bill->title }} · Balance: ₱{{ number_format($bill->balance_cents / 100, 2) }}. Payment details are subject to owner verification.</p>
    @if($method === 'GCash')
        @include('components.gcash', ['setting' => $setting])
    @endif
    @if($method === 'Cash')<p class="field-help">Enter the amount and date you paid the owner. Cash payments remain pending until the owner confirms receipt.</p>@endif
    <form method="POST" action="{{ route('tenant.payments.store', $bill) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="method" value="{{ $method }}">
        <div class="form-grid">
            <div class="field"><label for="method_display">Payment Method</label><input id="method_display" type="text" value="{{ $method }}" readonly></div>
            <div class="field"><label for="amount_paid">Amount Paid (₱)</label><input id="amount_paid" name="amount_paid" type="number" step="0.01" min="0.01" max="{{ $bill->balance_cents / 100 }}" value="{{ old('amount_paid', number_format($bill->balance_cents / 100, 2, '.', '')) }}" required>@error('amount_paid')<div class="error">{{ $message }}</div>@enderror</div>
            @if($method !== 'Cash')
            <div class="field"><label for="reference_number">Reference Number</label><input id="reference_number" type="text" name="reference_number" maxlength="100" value="{{ old('reference_number') }}" @required($method !== 'Cash')>@error('reference_number')<div class="error">{{ $message }}</div>@enderror</div>
            @endif
            <div class="field"><label for="paid_on">Date of Payment</label><input id="paid_on" type="date" name="paid_on" value="{{ old('paid_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>@error('paid_on')<div class="error">{{ $message }}</div>@enderror</div>
            @if($method !== 'Cash')
            <div class="field full"><label for="proof">Upload Proof of Payment</label><input id="proof" type="file" name="proof" accept="image/jpeg,image/png,application/pdf" @required($method !== 'Cash')><span class="muted small">JPG, PNG or PDF, up to 5 MB. Stored privately.</span>@error('proof')<div class="error">{{ $message }}</div>@enderror</div>
            @endif
            <div class="field full"><label for="note">Note (optional)</label><textarea id="note" name="note" maxlength="2000" placeholder="Anything you want the owner to know.">{{ old('note') }}</textarea></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit" @disabled($method === 'GCash' && !$setting?->gcash_number)>Send</button><a class="btn btn-outline" href="{{ route('tenant.payments.method', $bill) }}">Cancel</a></div>
    </form>
    @else
        <p>This bill is paid or has a payment awaiting review.</p><a href="{{ route('tenant.payments.show', $bill) }}">View Bill</a>
    @endif
</section>
@endsection
