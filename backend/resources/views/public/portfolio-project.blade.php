@extends('layouts.app')
@section('title', $item->title.' | '.$service['title'].' | Portable Creative Studio')
@section('content')
<section class="service-hero"><div class="container service-hero-layout"><div class="service-hero-copy"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><a href="{{ route('services.show', $service['route_slug'] ?? $serviceSlug) }}">{{ $service['title'] }}</a><span>/</span><span aria-current="page">{{ $item->title }}</span></nav><p class="eyebrow">PCS PROJECT GALLERY</p><h1>{{ $item->title }}</h1>@if($item->description)<p>{{ $item->description }}</p>@endif</div><div class="service-hero-art service-image-{{ $service['icon'] }}">@include('components.service-icon', ['icon' => $service['icon']])<span>{{ strtoupper($item->category?->name ?? $service['title']) }}</span></div></div></section>
<section class="section service-projects"><div class="container"><div class="section-heading"><p class="eyebrow">ORIGINAL PROJECT MEDIA</p><h2>{{ $item->media->count() }} photo(s) and video(s)</h2><p>Photos keep their original proportions. Select a photo to open the full size original.</p></div>
<div class="portfolio-project-gallery">
@foreach($item->media->sortByDesc('is_cover') as $media)
<article class="portfolio-project-media"><div class="portfolio-project-media-stage">@if($media->isVideo())<video controls preload="metadata" aria-label="{{ $media->title ?: $item->title }}"><source src="{{ route('portfolio.media.public', $media) }}" type="{{ $media->mime_type }}">Your browser does not support video playback.</video>@else<a href="{{ route('portfolio.media.public', $media) }}" target="_blank" rel="noopener" aria-label="Open original photo {{ $media->title ?: $item->title }}"><img src="{{ route('portfolio.media.public', $media) }}" alt="{{ $media->title ?: $item->title }}" loading="lazy"></a>@endif</div>@if($media->title || $media->description)<div class="work-card-copy">@if($media->title)<h3>{{ $media->title }}</h3>@endif @if($media->description)<p>{{ $media->description }}</p>@endif</div>@endif</article>
@endforeach
@if($item->media->isEmpty() && $item->image_path)
@php($legacyVideo = preg_match('/\.(mp4|webm|ogg|ogv|mov)$/i', $item->image_path))
<article class="portfolio-project-media"><div class="portfolio-project-media-stage">@if($legacyVideo)<video controls preload="metadata" aria-label="{{ $item->title }}" src="{{ asset(ltrim($item->image_path, '/')) }}"></video>@else<a href="{{ asset(ltrim($item->image_path, '/')) }}" target="_blank" rel="noopener"><img src="{{ asset(ltrim($item->image_path, '/')) }}" alt="{{ $item->title }}"></a>@endif</div></article>
@endif
</div></div></section>
@endsection
