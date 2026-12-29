<header class="site-header">
    <div class="container nav-shell">
        <a class="brand" href="{{ route('home') }}" aria-label="Portable Creative Studio home">
            <img src="{{ asset('images/brand-logo.png') }}" alt="" width="44" height="44">
            <span class="brand-name">PORTABLE <small>CREATIVE STUDIO</small></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" aria-label="Open navigation" data-menu-toggle>
            <span></span><span></span><span></span>
        </button>
        <nav class="primary-navigation" id="primary-navigation" aria-label="Main navigation" data-navigation>
            <a href="{{ route('home') }}#home" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('home') }}#services">Services</a>
            <a href="{{ route('home') }}#about">About Us</a>
            <a href="{{ route('home') }}#contact">Contact</a>
            @auth
                <a class="button button-small button-secondary" href="{{ route('customer.dashboard') }}">Customer Dashboard</a>
            @else
                <a class="button button-small button-secondary" href="{{ route('login') }}">Login</a>
            @endauth
        </nav>
    </div>
</header>
