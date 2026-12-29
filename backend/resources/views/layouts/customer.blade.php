@extends('layouts.app')

@section('content')
<section class="customer-portal">
    <div class="container customer-portal-layout">
        @include('customer.partials.navigation')
        <div class="customer-portal-content" id="customer-dashboard-content">
            @yield('customer-content')
        </div>
    </div>
</section>
@endsection
