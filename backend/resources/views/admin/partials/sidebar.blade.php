<aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}">
        <img src="{{ asset('images/brand-logo.png') }}" alt="" width="42" height="42">
        <span><strong>PCS</strong><small>STUDIO ADMIN</small></span>
    </a>
    <button class="admin-sidebar-toggle" type="button" aria-expanded="false" aria-controls="admin-navigation" data-admin-nav-toggle><span aria-hidden="true">☰</span> Menu</button>
    <nav class="admin-nav" id="admin-navigation">
        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span aria-hidden="true">⌂</span>Dashboard</a>
        <a href="{{ route('admin.customers.index') }}" @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif>Customers</a>
        <a href="{{ route('admin.bookings.index') }}" @if(request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Bookings</a>
        <a href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>Orders</a>
        <a href="{{ route('admin.projects.index') }}" @if(request()->routeIs('admin.projects.*')) aria-current="page" @endif>AI Projects</a>
        <a href="{{ route('admin.support.index') }}" @if(request()->routeIs('admin.support.*')) aria-current="page" @endif>Support Tickets</a>
        <a href="{{ route('admin.files.index') }}" @if(request()->routeIs('admin.files.*')) aria-current="page" @endif>Customer Files</a>
        <a href="{{ route('admin.portfolio.index') }}" @if(request()->routeIs('admin.portfolio.*')) aria-current="page" @endif>Portfolio / Our Work</a>
        <a href="{{ route('admin.notifications.index') }}" @if(request()->routeIs('admin.notifications.*')) aria-current="page" @endif>Notifications</a>
        <a href="{{ route('admin.settings.index') }}" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>Settings</a>
    </nav>
    <form method="post" action="{{ route('admin.logout') }}" class="admin-logout-form">
        @csrf
        <button type="submit"><span aria-hidden="true">↪</span>Logout</button>
    </form>
</aside>
