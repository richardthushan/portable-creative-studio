@extends('layouts.customer')

@section('title', 'Notifications | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">ACCOUNT UPDATES</p><h1>Notifications</h1><p>Updates addressed to your customer account.</p></header>
<section class="customer-panel customer-wide-panel">
    @if($notifications->isNotEmpty())
        <div class="customer-record-list">@foreach($notifications as $notification)<article class="customer-notification-row"><div class="customer-panel-heading"><strong>{{ $notification->data['title'] ?? 'PCS update' }}</strong><small>{{ $notification->created_at->format('M j, Y · g:i a') }}</small></div><p>{{ $notification->data['message'] ?? 'There is an update on your account.' }}</p></article>@endforeach</div>
        {{ $notifications->links() }}
    @else
        <div class="customer-empty"><p>No notifications yet.</p><small>PCS account updates will appear here.</small></div>
    @endif
</section>
@endsection
