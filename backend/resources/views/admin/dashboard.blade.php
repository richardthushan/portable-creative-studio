@extends('layouts.admin')

@section('title', 'Admin Dashboard | Portable Creative Studio')
@section('page-heading', 'Dashboard')

@section('content')
<div class="admin-page-intro"><p>Studio activity at a glance, based on current PCS records.</p><span class="admin-updated">Updated {{ now()->format('M j, Y · g:i a') }}</span></div>

<section class="admin-stat-grid" aria-label="Studio statistics">
    <article class="admin-stat-card"><span class="admin-stat-icon">♙</span><div><small>Customers</small><strong>{{ number_format($statistics['customers']) }}</strong><span>Customer accounts</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">B</span><div><small>Total bookings</small><strong>{{ number_format($statistics['bookings']) }}</strong><span>{{ number_format($statistics['pending_bookings']) }} pending</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">B</span><div><small>Pending bookings</small><strong>{{ number_format($statistics['pending_bookings']) }}</strong><span>Awaiting studio review</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">O</span><div><small>Total orders</small><strong>{{ number_format($statistics['orders']) }}</strong><span>{{ number_format($statistics['pending_orders']) }} pending</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">O</span><div><small>Active orders</small><strong>{{ number_format($statistics['active_orders']) }}</strong><span>Confirmed or in progress</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">AI</span><div><small>Total AI projects</small><strong>{{ number_format($statistics['projects']) }}</strong><span>{{ number_format($statistics['pending_projects']) }} pending</span></div></article>
    <article class="admin-stat-card"><span class="admin-stat-icon">✉</span><div><small>Open support tickets</small><strong>{{ number_format($statistics['open_support_tickets']) }}</strong><span>Needs studio attention</span></div></article>
</section>

<div class="admin-dashboard-grid">
    <section class="admin-panel admin-panel-wide" aria-labelledby="pending-bookings-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">CUSTOMER REQUESTS</p><h2 id="pending-bookings-heading">Pending bookings</h2></div><span class="admin-count-pill">{{ $statistics['pending_bookings'] }} pending</span></div>
        @if($pendingBookings->isNotEmpty())
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Customer</th><th>Service</th><th>Preferred date</th><th>Submitted</th></tr></thead><tbody>
            @foreach($pendingBookings as $booking)<tr><td><strong>{{ $booking->customer?->name ?? 'Account unavailable' }}</strong><small>{{ $booking->customer?->email }}</small></td><td>{{ $booking->service_name }}</td><td>{{ $booking->preferred_date->format('M j, Y') }}</td><td>{{ $booking->created_at->format('M j') }}</td></tr>@endforeach
            </tbody></table></div>
        @else
            <div class="admin-empty"><span aria-hidden="true">✓</span><strong>No pending bookings</strong><p>New customer booking requests will appear here.</p></div>
        @endif
    </section>

    <section class="admin-panel" aria-labelledby="recent-bookings-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">LATEST ACTIVITY</p><h2 id="recent-bookings-heading">Recent bookings</h2></div><a href="{{ route('admin.bookings.index') }}">Manage</a></div>
        @if($recentBookings->isNotEmpty())<div class="admin-record-list">@foreach($recentBookings as $booking)<article class="admin-record"><span class="admin-record-mark">B</span><div><strong>{{ $booking->service_name }}</strong><small>{{ $booking->customer?->name ?? 'Account unavailable' }} · {{ $booking->created_at->diffForHumans() }}</small></div><span class="admin-status">{{ str($booking->status)->replace('_', ' ')->title() }}</span></article>@endforeach</div>
        @else<div class="admin-empty admin-empty-compact"><strong>No bookings yet</strong><p>Customer requests will appear here.</p></div>@endif
    </section>


    <section class="admin-panel" aria-labelledby="recent-customers-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">NEW ACCOUNTS</p><h2 id="recent-customers-heading">Recent customer registrations</h2></div><a href="{{ route('admin.customers.index') }}">All customers</a></div>
        @if($recentCustomers->isNotEmpty())<div class="admin-record-list">@foreach($recentCustomers as $customer)<article class="admin-record"><span class="admin-record-mark">C</span><div><strong>{{ $customer->name }}</strong><small>{{ $customer->email }} · {{ $customer->created_at->diffForHumans() }}</small></div></article>@endforeach</div>@else<div class="admin-empty admin-empty-compact"><strong>No customer accounts yet</strong></div>@endif
    </section>

    <section class="admin-panel" aria-labelledby="recent-orders-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">FULFILMENT</p><h2 id="recent-orders-heading">Recent orders</h2></div><a href="{{ route('admin.orders.index') }}">Manage</a></div>
        @if($recentOrders->isNotEmpty())<div class="admin-record-list">@foreach($recentOrders as $order)<article class="admin-record"><span class="admin-record-mark">O</span><div><strong>{{ $order->reference }} · {{ $order->booking?->service_name ?? 'Studio service' }}</strong><small>{{ $order->customer?->name ?? 'Account unavailable' }} · {{ $order->created_at->diffForHumans() }}</small></div><span class="admin-status">{{ $order->statusLabel() }}</span></article>@endforeach</div>
        @else<div class="admin-empty admin-empty-compact"><strong>No confirmed orders yet</strong><p>Orders appear after staff confirms a booking.</p></div>@endif
    </section>

    <section class="admin-panel" aria-labelledby="active-ai-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">AI REQUESTS</p><h2 id="active-ai-heading">Active AI projects</h2></div><a href="{{ route('admin.projects.index') }}">Manage</a></div>
        @if($activeAiProjects->isNotEmpty())<div class="admin-record-list">@foreach($activeAiProjects as $project)<article class="admin-record"><span class="admin-record-mark">AI</span><div><strong>{{ str($project->instructions)->limit(72) }}</strong><small>{{ $project->customer?->name ?? 'Account unavailable' }} · {{ $project->statusLabel() }} · {{ $project->created_at->diffForHumans() }}</small></div></article>@endforeach</div>
        @else<div class="admin-empty admin-empty-compact"><strong>No active AI requests</strong><p>Submitted requests will appear here.</p></div>@endif
    </section>

    <section class="admin-panel" aria-labelledby="support-tickets-heading">
        <div class="admin-panel-heading"><div><p class="eyebrow">CUSTOMER CARE</p><h2 id="support-tickets-heading">Open support tickets</h2></div><a href="{{ route('admin.support.index') }}">Manage</a></div>
        @if($openSupportTickets->isNotEmpty())<div class="admin-record-list">@foreach($openSupportTickets as $ticket)<article class="admin-record"><span class="admin-record-mark">S</span><div><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->customer?->name ?? 'Account unavailable' }} · {{ $ticket->created_at->diffForHumans() }}</small></div><span class="admin-status">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></article>@endforeach</div>
        @else<div class="admin-empty admin-empty-compact"><strong>No open support tickets</strong><p>Customer support requests will appear here.</p></div>@endif
    </section>
</div>
@endsection
