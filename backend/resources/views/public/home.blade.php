@extends('layouts.app')

@section('title', 'Portable Creative Studio | Create Beyond Limits')

@section('content')
<section class="hero" id="home" aria-labelledby="hero-title">
    <div class="container hero-layout">
        <div class="hero-content">
            <p class="eyebrow"><span class="status-dot"></span> INDEPENDENT CREATIVE STUDIO</p>
            <h1 id="hero-title">CREATE<br><span class="gradient-text">BEYOND</span><br>LIMITS<span class="hero-period">.</span></h1>
            <p class="hero-slogan">ANYWHERE. ANYTIME.</p>
            <p class="hero-copy">Photography, videography, graphic design, video editing and printing &mdash; thoughtful creative solutions shaped around your ideas.</p>
            <div class="hero-actions">
                <a class="button" href="#services">Explore Services <span aria-hidden="true">&rarr;</span></a>
            </div>
            <a class="hero-booking-link" href="{{ route('login', ['next' => 'booking']) }}"><span>Ready to start a project?</span><strong>Online Booking <span aria-hidden="true">&rarr;</span></strong></a>
        </div>
        <div class="hero-art" aria-label="Portable Creative Studio hummingbird brand mark">
            <img src="{{ asset('images/brand-logo.png') }}" alt="Portable Creative Studio hummingbird logo" width="320" height="320">
        </div>
    </div>
    <a class="hero-scroll" href="#services"><span aria-hidden="true">&darr;</span> SCROLL TO EXPLORE</a>
</section>

<section class="section services-section" id="services" aria-labelledby="services-title">
    <div class="container">
        <div class="section-heading section-heading-row">
            <div><p class="eyebrow">WHAT WE DO</p><h2 id="services-title">Creative services,<br><span class="gradient-text">made personal.</span></h2></div>
            <p>Explore the studio&rsquo;s creative services and the work completed in each area.</p>
        </div>
        <div class="service-grid">
            @foreach ($services as $slug => $service)
                <a class="service-card" href="{{ route('services.show', ['service' => $service['route_slug'] ?? $slug]) }}">
                    <span class="service-index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="service-image service-image-{{ $service['icon'] }}">@include('components.service-icon', ['icon' => $service['icon']])</span>
                    <span class="service-card-copy"><span class="service-title">{{ $service['title'] }}</span><span class="service-description">{{ $service['description'] }}</span></span>
                    <span class="card-link">Explore Service <span aria-hidden="true">&rarr;</span></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="about-section" id="about" aria-labelledby="about-title">
    <div class="container about-layout">
        <div class="about-note"><p class="eyebrow">OUR APPROACH</p><span>Ideas to<br>finished work.</span></div>
        <div class="about-copy"><p class="eyebrow">ABOUT US</p><h2 id="about-title">CREATE BEYOND<br><span class="gradient-text">LIMITS.</span></h2><p class="about-slogan">ANYWHERE. ANYTIME.</p><p>Portable Creative Studio brings photography, video, design, editing and print together in one flexible studio. We listen first, use technology with purpose, and take care with every detail.</p></div>
    </div>
</section>

<section class="section contact-section" id="contact" aria-labelledby="contact-title">
    <div class="container contact-layout">
        <div><p class="eyebrow">CONTACT</p><h2 id="contact-title">Have an idea?<br><span class="gradient-text">Let&rsquo;s talk.</span></h2><p class="contact-intro">Tell us a little about what you have in mind.</p></div>
        <div class="contact-details">
            <a class="contact-link" href="tel:+94755866297"><span class="contact-label">PHONE</span><span>+94755866297</span><span class="contact-arrow" aria-hidden="true">&rarr;</span></a>
            <a class="contact-link" href="mailto:graphicsportable@gmail.com"><span class="contact-label">EMAIL</span><span>graphicsportable@gmail.com</span><span class="contact-arrow" aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>
@endsection
