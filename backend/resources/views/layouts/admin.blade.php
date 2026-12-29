<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111114">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PCS Admin')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-main">Skip to content</a>
    <div class="admin-shell">
        @include('admin.partials.sidebar')
        <main class="admin-main" id="admin-main" tabindex="-1">
            <div class="admin-mobile-top"><button type="button" class="admin-mobile-menu" aria-expanded="false" aria-controls="admin-sidebar" data-admin-nav-toggle>Menu</button><span>PCS ADMIN</span></div>
            <header class="admin-topbar">
                <div><p class="eyebrow">PORTABLE CREATIVE STUDIO</p><h1>@yield('page-heading', 'Admin Dashboard')</h1></div>
                <div class="admin-user-chip"><span class="admin-avatar" aria-hidden="true">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>Administrator</small></span></div>
            </header>
            @if($errors->any())
                <div class="admin-flash admin-flash-error" role="alert">
                    <strong>Please review the following:</strong>
                    <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
