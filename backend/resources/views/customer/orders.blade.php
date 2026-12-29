@extends('layouts.customer')

@section('title', 'My Orders | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">HUMAN CREATIVE SERVICES</p><h1>My Orders</h1><p>Orders for photography, videography, design, editing, printing and albums.</p></header>
<section class="customer-panel customer-wide-panel">
    @if($orders->isNotEmpty())
        <div class="customer-table-wrap"><table class="customer-table"><thead><tr><th>Order reference</th><th>Service</th><th>Order date</th><th>Status</th><th>Progress</th><th>Expected completion</th></tr></thead><tbody>
        @foreach($orders as $order)<tr><td><a class="inline-link" href="{{ route('customer.orders.show', $order) }}">{{ $order->reference }}</a></td><td>{{ $order->booking->service_name }}</td><td>{{ $order->created_at->format('M j, Y') }}</td><td><span class="customer-status">{{ $order->statusLabel() }}</span></td><td>{{ $order->progress }}%</td><td>{{ $order->expected_completion_date?->format('M j, Y') ?? 'Not set' }}</td></tr>@endforeach
        </tbody></table></div>
        {{ $orders->links() }}
    @else
        <div class="customer-empty customer-empty-large"><span class="eyebrow">NO CONFIRMED ORDERS</span><h2>Your confirmed studio orders will appear here.</h2><p>Booking requests remain under My Bookings until PCS confirms them and creates an order.</p><a class="button button-secondary" href="{{ route('customer.bookings') }}">View my bookings <span aria-hidden="true">&rarr;</span></a></div>
    @endif
</section>
@endsection
