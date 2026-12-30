@extends('layouts.app')

@section('title', $service['title'].' | Portable Creative Studio')

@section('content')
<section class="service-hero">
    <div class="container service-hero-layout">
        <div class="service-hero-copy">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('home') }}#services">Services</a><span aria-hidden="true">/</span><span aria-current="page">{{ $service['title'] }}</span></nav>
            <p class="eyebrow">PORTABLE CREATIVE STUDIO / SERVICES</p>
            <h1>{{ $service['title'] }}</h1>
            <p>{{ $service['intro'] }}</p>
        </div>
        <div class="service-hero-art service-image-{{ $service['icon'] }}">@include('components.service-icon', ['icon' => $service['icon']])<span>{{ strtoupper($service['title']) }}</span></div>
    </div>
</section>

<section class="section service-projects" id="projects" aria-labelledby="projects-title">
    <div class="container">
        <div class="section-heading section-heading-row">
            <div><p class="eyebrow">REAL STUDIO WORK</p><h2 id="projects-title">Previous projects</h2></div>
            <p>Published projects from Portable Creative Studio in {{ strtolower($service['title']) }}.</p>
        </div>
        @if ($projects->isNotEmpty())
            <div class="portfolio-grid" aria-label="Published {{ $service['title'] }} projects">
                @foreach ($projects as $item)
                    @php
                        $projectPath = $item->image_path;
                        $isVideo = $projectPath && preg_match('/\.(mp4|webm|ogg|ogv|mov)(\?.*)?$/i', $projectPath);
                        $mediaPath = $isVideo ? $projectPath : ($item->thumbnail_path ?: $projectPath);
                        $localMediaPath = $mediaPath ? ltrim($mediaPath, '/') : null;
                        $mediaExists = $localMediaPath && !str_contains($localMediaPath, '..') && is_file(public_path($localMediaPath));
                        $mediaUrl = $mediaExists ? asset($localMediaPath) : null;
                        $posterPath = $item->thumbnail_path ? ltrim($item->thumbnail_path, '/') : null;
                        $posterExists = $posterPath && !str_contains($posterPath, '..') && is_file(public_path($posterPath));
                        $newMedia = $item->media->sortByDesc('is_cover')->values();
                    @endphp
                    <article class="work-card">
                        <div class="work-media">
                            @if ($newMedia->isNotEmpty() && $newMedia->first()->isVideo())
                                @php($firstMedia = $newMedia->first())
                                <video controls preload="metadata" aria-label="{{ $item->title }}"><source src="{{ route('portfolio.media.public', $firstMedia) }}" type="{{ $firstMedia->mime_type }}">Your browser does not support video playback.</video>
                            @elseif ($newMedia->isNotEmpty())
                                @php($firstMedia = $newMedia->first())
                                <img src="{{ route('portfolio.media.public', $firstMedia) }}" alt="{{ $item->title }}" loading="lazy">
                            @elseif ($mediaUrl && $isVideo)
                                <video controls preload="metadata" aria-label="{{ $item->title }}" @if($posterExists) poster="{{ asset($posterPath) }}" @endif><source src="{{ $mediaUrl }}">Your browser does not support video playback.</video>
                            @elseif ($mediaUrl)
                                <img src="{{ $mediaUrl }}" alt="{{ $item->title }}" loading="lazy">
                            @else
                                <div class="work-media-empty"><span class="eyebrow">{{ $item->category?->name ?? $service['title'] }}</span></div>
                            @endif
                        </div>
                        @if ($newMedia->count() > 1)
                            <div class="work-media-thumbnails" aria-label="Additional project media">
                                @foreach ($newMedia->skip(1) as $extraMedia)
                                    <a href="{{ route('portfolio.media.public', $extraMedia) }}" target="_blank" rel="noopener" aria-label="Open {{ $extraMedia->isVideo() ? 'video' : 'photo' }} for {{ $item->title }}">{{ $extraMedia->isVideo() ? '▶ Video' : 'View photo' }}</a>
                                @endforeach
                            </div>
                        @endif
                        <div class="work-card-copy"><p class="eyebrow">{{ $item->category?->name ?? $service['title'] }}</p><h3>{{ $item->title }}</h3>@if ($item->description)<p>{{ $item->description }}</p>@endif</div>
                        <a class="portfolio-project-link" href="{{ route('services.portfolio.show', ['service' => $service['route_slug'] ?? $serviceSlug, 'item' => $item]) }}">Open project gallery <span aria-hidden="true">&rarr;</span></a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="service-portfolio-empty" role="status"><span class="eyebrow">{{ strtoupper($service['title']) }}</span><p>There are no published {{ strtolower($service['title']) }} projects to show yet. Completed work will appear here when it is published.</p></div>
        @endif
    </div>
</section>

<section class="service-booking-cta" aria-labelledby="booking-cta-title">
    <div class="container service-booking-inner">
        <div><p class="eyebrow">YOUR PROJECT STARTS HERE</p><h2 id="booking-cta-title">Love our work?</h2><p>Would you like to book {{ strtolower($service['title']) }} with Portable Creative Studio?</p></div>
        <a class="button service-booking-button" href="{{ route('login', ['next' => 'booking', 'service' => $serviceSlug]) }}">Book This Service <span aria-hidden="true">&rarr;</span></a>
    </div>
</section>
@endsection
