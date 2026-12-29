@extends('layouts.customer')

@section('title', 'Customer Dashboard | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading">
    <p class="eyebrow">CUSTOMER DASHBOARD</p>
    <h1>Welcome, <span class="gradient-text">{{ $customer->name }}</span></h1>
    <p>Your PCS services and account activity in one place.</p>
</header>

<div class="customer-summary-grid" aria-label="Account summary">
    <article class="customer-summary-card"><span>Total Bookings</span><strong>{{ $bookingCount }}</strong><small>Booking requests sent to PCS</small></article>
    <article class="customer-summary-card is-unavailable"><span>Active Projects</span><strong>&mdash;</strong><small>Project tracking is not connected yet</small></article>
    <article class="customer-summary-card is-unavailable"><span>My Orders</span><strong>&mdash;</strong><small>Order records are not connected yet</small></article>
    <article class="customer-summary-card is-unavailable"><span>Pending Payments</span><strong>&mdash;</strong><small>Payment records are not connected yet</small></article>
</div>

<div class="customer-overview-grid">
    <section class="customer-panel" aria-labelledby="recent-bookings-title">
        <div class="customer-panel-heading"><div><p class="eyebrow">YOUR REQUESTS</p><h2 id="recent-bookings-title">Recent bookings</h2></div><a href="{{ route('customer.bookings') }}">View all <span aria-hidden="true">&rarr;</span></a></div>
        @if($bookings->isNotEmpty())
            <div class="customer-record-list">
                @foreach($bookings as $booking)
                    <a class="customer-record-row" href="{{ route('customer.bookings') }}"><span><strong>{{ $booking->service_name }}</strong><small>Preferred {{ $booking->preferred_date->format('M j, Y') }}</small></span><span class="customer-status">{{ str($booking->status)->replace('_', ' ')->title() }}</span></a>
                @endforeach
            </div>
        @else
            <div class="customer-empty"><p>No booking requests yet.</p><a class="inline-link" href="{{ route('home') }}#services">Explore services <span aria-hidden="true">&rarr;</span></a></div>
        @endif
        <p class="customer-disclaimer">A request does not reserve a date. PCS will contact you to confirm availability.</p>
    </section>

    <section class="customer-panel" aria-labelledby="notifications-title">
        <div class="customer-panel-heading"><div><p class="eyebrow">ACCOUNT UPDATES</p><h2 id="notifications-title">Notifications</h2></div><a href="{{ route('customer.notifications') }}">View all <span aria-hidden="true">&rarr;</span></a></div>
        @if($notifications->isNotEmpty())
            <div class="customer-record-list">
                @foreach($notifications as $notification)
                    <article class="customer-notification-row"><strong>{{ $notification->data['title'] ?? 'PCS update' }}</strong><p>{{ $notification->data['message'] ?? 'There is an update on your account.' }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></article>
                @endforeach
            </div>
        @else
            <div class="customer-empty"><p>No notifications yet.</p><small>Account updates will appear here.</small></div>
        @endif
    </section>

    <section class="customer-panel customer-panel-quiet" aria-labelledby="recent-orders-title">
        <div class="customer-panel-heading"><div><p class="eyebrow">HUMAN CREATIVE SERVICES</p><h2 id="recent-orders-title">Recent orders</h2></div><a href="{{ route('customer.orders') }}">Orders <span aria-hidden="true">&rarr;</span></a></div>
        <div class="customer-empty"><p>Order tracking is not connected yet.</p><a class="inline-link" href="{{ route('home') }}#services">Explore creative services <span aria-hidden="true">&rarr;</span></a></div>
    </section>

    <section class="customer-panel customer-panel-quiet" aria-labelledby="recent-ai-title">
        <div class="customer-panel-heading"><div><p class="eyebrow">AI SERVICES</p><h2 id="recent-ai-title">Recent AI projects</h2></div><a href="{{ route('customer.ai-projects') }}">Projects <span aria-hidden="true">&rarr;</span></a></div>
        <div class="customer-empty"><p>AI project history is not connected yet.</p><a class="inline-link" href="{{ route('ai-services') }}">Explore AI services <span aria-hidden="true">&rarr;</span></a></div>
    </section>
</div>

<section class="customer-quick-actions" aria-label="Quick actions">
    <a href="{{ route('ai-services') }}"><span class="eyebrow">AI SERVICES</span><strong>Explore AI services <span aria-hidden="true">&rarr;</span></strong><small>See the current workspace availability.</small></a>
    <a href="{{ route('home') }}#services"><span class="eyebrow">HUMAN CREATIVE SERVICES</span><strong>Explore studio services <span aria-hidden="true">&rarr;</span></strong><small>Photography, video, design and print.</small></a>
    <a href="{{ route('booking.create') }}"><span class="eyebrow">BOOKING REQUEST</span><strong>Start a service request <span aria-hidden="true">&rarr;</span></strong><small>Send a request for PCS to review.</small></a>
</section>
@endsection
