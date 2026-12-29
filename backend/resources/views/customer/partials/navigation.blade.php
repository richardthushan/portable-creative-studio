<nav class="customer-sidebar" aria-label="Customer dashboard">
    <a class="customer-sidebar-brand" href="{{ route('customer.dashboard') }}">
        <span class="eyebrow">PORTABLE CREATIVE STUDIO</span>
        <strong>Customer Space</strong>
    </a>
    <div class="customer-sidebar-links">
        <a href="{{ route('customer.dashboard') }}" @if(request()->routeIs('customer.dashboard')) aria-current="page" @endif><span aria-hidden="true">01</span>Dashboard</a>
        <a href="{{ route('customer.bookings') }}" @if(request()->routeIs('customer.bookings')) aria-current="page" @endif><span aria-hidden="true">02</span>My Bookings</a>
        <a href="{{ route('customer.ai-projects') }}" @if(request()->routeIs('customer.ai-projects')) aria-current="page" @endif><span aria-hidden="true">03</span>My AI Projects</a>
        <a href="{{ route('customer.orders') }}" @if(request()->routeIs('customer.orders')) aria-current="page" @endif><span aria-hidden="true">04</span>My Orders</a>
        <a href="{{ route('customer.uploads') }}" @if(request()->routeIs('customer.uploads')) aria-current="page" @endif><span aria-hidden="true">05</span>Upload Files</a>
        <a href="{{ route('customer.payments') }}" @if(request()->routeIs('customer.payments')) aria-current="page" @endif><span aria-hidden="true">06</span>Payment History</a>
        <a href="{{ route('customer.notifications') }}" @if(request()->routeIs('customer.notifications')) aria-current="page" @endif><span aria-hidden="true">07</span>Notifications</a>
        <a href="{{ route('customer.profile') }}" @if(request()->routeIs('customer.profile')) aria-current="page" @endif><span aria-hidden="true">08</span>Profile Settings</a>
        <a href="{{ route('customer.support') }}" @if(request()->routeIs('customer.support')) aria-current="page" @endif><span aria-hidden="true">09</span>Support / Contact Us</a>
    </div>
    <form method="post" action="{{ route('customer.logout') }}" class="customer-sidebar-logout">
        @csrf
        <button type="submit"><span aria-hidden="true">10</span>Logout</button>
    </form>
</nav>
