<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-brand-block">
            <a class="brand footer-brand" href="{{ route('home') }}#home" aria-label="Portable Creative Studio home">
                <img src="{{ asset('images/brand-logo.png') }}" alt="" width="42" height="42">
                <span class="brand-name">PORTABLE <small>CREATIVE STUDIO</small></span>
            </a>
            <p>CREATE BEYOND LIMITS<br>ANYWHERE. ANYTIME.</p>
        </div>
        <nav class="footer-navigation" aria-label="Footer navigation">
            <span class="footer-heading">EXPLORE</span>
            <a href="{{ route('home') }}#home">Home</a>
            <a href="{{ route('home') }}#services">Services</a>
            <a href="{{ route('home') }}#about">About Us</a>
            <a href="{{ route('home') }}#contact">Contact</a>
            <a href="{{ route('login', ['next' => 'booking']) }}">Online Booking</a>
            <a href="{{ route('login', ['next' => 'ai-services']) }}">AI Services</a>
        </nav>
        <div class="footer-contact">
            <span class="footer-heading">CONTACT</span>
            <a href="tel:+94755866297">+94755866297</a>
            <a href="mailto:graphicsportable@gmail.com">graphicsportable@gmail.com</a>
        </div>
    </div>
    <div class="container footer-bottom"><span>&copy; {{ now()->year }} Portable Creative Studio</span><a href="{{ route('home') }}#home">Back to top &uarr;</a></div>
</footer>
