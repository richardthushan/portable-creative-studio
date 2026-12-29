@extends('layouts.app')

@section('title', 'AI Services | Portable Creative Studio')

@section('content')
<section class="page-shell ai-page">
    <div class="container ai-workspace">
        <p class="eyebrow">CUSTOMER / AI SERVICES</p>
        <h1 class="page-title">Creative work,<br><span class="gradient-text">with AI.</span></h1>
        <p class="page-intro">You are signed in as {{ auth()->user()->name }}. PCS&rsquo;s AI service tools are not connected to a processing provider yet, so no AI project can be started here.</p>
        <div class="ai-status card"><span class="ai-status-mark">AI</span><div><p class="eyebrow">WORKSPACE STATUS</p><h2>AI processing is not available yet.</h2><p>We&rsquo;ll enable project creation once the existing AI integration is connected. Your account and portfolio data remain unchanged.</p></div></div>
        <a class="inline-link" href="{{ route('home') }}#services">Back to Services <span aria-hidden="true">&larr;</span></a>
    </div>
</section>
@endsection
