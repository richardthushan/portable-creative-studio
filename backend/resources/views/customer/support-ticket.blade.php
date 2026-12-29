@extends('layouts.customer')

@section('title', 'Support Request | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">SUPPORT REQUEST</p><h1>{{ $ticket->subject }}</h1><p><a class="inline-link" href="{{ route('customer.support') }}">&larr; All support requests</a></p></header>
<section class="customer-panel customer-wide-panel">
    <div class="customer-panel-heading"><div><p class="eyebrow">{{ $ticket->categoryLabel() }}</p><h2>Ticket #{{ $ticket->id }}</h2></div><span class="customer-status">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></div>
    <p class="customer-disclaimer">Submitted {{ $ticket->created_at->format('M j, Y · g:i a') }}</p>
    <article class="customer-notification-row"><strong>Your message</strong><p class="request-message">{{ $ticket->message }}</p></article>
</section>
<section class="customer-panel customer-wide-panel">
    <div class="customer-panel-heading"><div><p class="eyebrow">CONVERSATION</p><h2>Studio responses</h2></div></div>
    @if($ticket->replies->isNotEmpty())
        <div class="customer-record-list">@foreach($ticket->replies as $reply)<article class="customer-notification-row"><strong>{{ $reply->is_staff ? 'PCS Studio Team' : 'You' }}</strong><p class="request-message">{{ $reply->message }}</p><small>{{ $reply->created_at->format('M j, Y · g:i a') }}</small></article>@endforeach</div>
    @else
        <div class="customer-empty"><p>No responses yet.</p><small>The studio team will add replies here.</small></div>
    @endif
</section>
@endsection
