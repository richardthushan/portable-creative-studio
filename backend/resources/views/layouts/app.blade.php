<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111114">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Portable Creative Studio - thoughtful creative work, wherever you need it.">
    <title>@yield('title', 'Portable Creative Studio')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    @include('components.navbar')
    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>
    @include('components.footer')
</body>
</html>
