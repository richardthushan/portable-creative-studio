@extends('layouts.customer')

@section('title', 'Support | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">WE ARE HERE TO HELP</p><h1>Support / Contact Us</h1><p>Submit a request and follow responses from the studio team.</p></header>
<section class="customer-panel customer-wide-panel">
    @if(session('ticket_submitted'))<div class="form-success" role="status">{{ session('ticket_submitted') }}</div>@endif
    @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
    <h2>New support request</h2>
    <form class="form-stack customer-request-form" method="post" action="{{ route('customer.support.store') }}">
        @csrf
        <label class="field">Subject<input name="subject" maxlength="180" value="{{ old('subject') }}" required>@error('subject')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label class="field">Category<select name="category" required><option value="">Choose a category</option>@foreach($categories as $value => $label)<option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>@endforeach</select>@error('category')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label class="field">Message<textarea name="message" rows="5" maxlength="5000" required>{{ old('message') }}</textarea>@error('message')<span class="field-error">{{ $message }}</span>@enderror</label>
        <button class="button" type="submit">Submit support request <span aria-hidden="true">&rarr;</span></button>
    </form>
</section>
<section class="customer-panel customer-wide-panel customer-list-panel">
    <div class="customer-panel-heading"><div><p class="eyebrow">YOUR REQUESTS</p><h2>Support tickets</h2></div></div>
    @if($tickets->isNotEmpty())
        <div class="customer-record-list">@foreach($tickets as $ticket)<a class="customer-record-row" href="{{ route('customer.support.show', $ticket) }}"><span><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->categoryLabel() }} · {{ $ticket->created_at->format('M j, Y') }}</small></span><span class="customer-status">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></a>@endforeach</div>
        {{ $tickets->links() }}
    @else
        <div class="customer-empty"><p>No support requests yet.</p><small>Your submitted tickets and studio replies will appear here.</small></div>
    @endif
</section>
<section class="customer-panel customer-support-grid" aria-label="Direct studio contact">
    <a class="customer-support-link" href="tel:+94755866297"><span class="eyebrow">PHONE</span><strong>+94755866297</strong><small>Call Portable Creative Studio</small></a>
    <a class="customer-support-link" href="mailto:graphicsportable@gmail.com"><span class="eyebrow">EMAIL</span><strong>graphicsportable@gmail.com</strong><small>Email the studio</small></a>
</section>
@endsection
