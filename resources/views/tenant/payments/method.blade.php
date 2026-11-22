@extends('layouts.tenant')
@section('title', 'Choose Payment Method')

@section('content')
@include('components.back-button', ['href' => route('tenant.payments.show', $bill), 'label' => 'Back to Payment Details'])

<h1>Choose Payment Method</h1>
<section class="card portal-form">
    <p>Amount to pay: <strong>₱{{ number_format($bill->balance_cents / 100, 2) }}</strong> · {{ $bill->title }}</p>
    @if($bill->balance_cents > 0 && ! $bill->has_pending)
        <form method="GET" action="{{ route('tenant.payments.create', $bill) }}">
            <fieldset class="method-grid"><legend class="muted">Select a payment method</legend>
            @foreach(\App\Models\Payment::METHODS as $method)
                <label class="method-card"><input type="radio" name="method" value="{{ $method }}" required @checked($loop->first)><strong>{{ $method }}</strong><span class="muted">{{ $method === 'Cash' ? 'Pay the owner in person, then submit the details for verification.' : 'Arrange the transfer with the owner, then upload proof of payment.' }}</span></label>
            @endforeach
            </fieldset>
            <p class="muted small">The owner’s GCash account details appear on the next page. Payment is marked Paid only after owner verification.</p>
            <div class="card-actions"><button class="btn btn-primary" type="submit">Continue</button><a class="btn btn-outline" href="{{ route('tenant.payments.show', $bill) }}">Cancel</a></div>
        </form>
    @else
        <p>This bill is paid or has a payment awaiting review.</p>
        <a class="btn btn-outline" href="{{ route('tenant.payments.show', $bill) }}">View Bill</a>
    @endif
</section>
@endsection
