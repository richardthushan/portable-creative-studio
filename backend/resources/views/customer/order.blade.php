@extends('layouts.customer')

@section('title', 'Order '.$order->reference.' | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">CUSTOMER ORDER</p><h1>{{ $order->reference }}</h1><p><a class="inline-link" href="{{ route('customer.orders') }}">&larr; All orders</a></p></header>
<section class="customer-panel customer-wide-panel">
    <div class="customer-panel-heading"><div><p class="eyebrow">{{ $order->booking->service_name }}</p><h2>Order details</h2></div><span class="customer-status">{{ $order->statusLabel() }}</span></div>
    <dl class="customer-order-facts"><div><dt>Order date</dt><dd>{{ $order->created_at->format('M j, Y') }}</dd></div><div><dt>Project progress</dt><dd>{{ $order->progress }}%</dd></div><div><dt>Expected completion</dt><dd>{{ $order->expected_completion_date?->format('M j, Y') ?? 'Not set by studio' }}</dd></div><div><dt>Preferred booking date</dt><dd>{{ $order->booking->preferred_date->format('M j, Y') }}</dd></div></dl>
    <div class="customer-order-progress" role="progressbar" aria-label="Project progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $order->progress }}"><span style="width: {{ $order->progress }}%"></span></div>
    <h3>Confirmed booking details</h3><p class="request-message">{{ $order->booking->details }}</p>
    @if($order->customer_notes)<h3>Studio notes</h3><p class="request-message">{{ $order->customer_notes }}</p>@endif
</section>
<section class="customer-panel customer-wide-panel">
    <div class="customer-panel-heading"><div><p class="eyebrow">PROJECT ACTIVITY</p><h2>Progress updates</h2></div></div>
    @if($order->updates->isNotEmpty())<div class="customer-record-list">@foreach($order->updates as $update)<article class="customer-notification-row"><p class="request-message">{{ $update->note }}</p><small>{{ $update->created_at->format('M j, Y · g:i a') }}</small></article>@endforeach</div>@else<div class="customer-empty"><p>No progress updates yet.</p><small>Studio updates will appear here.</small></div>@endif
</section>
@endsection
