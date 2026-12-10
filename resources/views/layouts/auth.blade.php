<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Welcome') · BayanAlert</title><link rel="stylesheet" href="{{ asset('css/bayanalert.css') }}"></head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-brand-panel">
        <a class="brand brand-light" href="{{ route('login') }}"><span class="brand-mark brand-mark-light">BA</span><span><strong>BayanAlert</strong><small>Barangay Talon · Amadeo</small></span></a>
        <div class="auth-message">
            <span class="eyebrow-light">YOUR COMMUNITY, CONNECTED</span>
            <h1>Report. Respond.<br><span>Recover.</span></h1>
            <p>Help your barangay respond to everyday concerns and emergencies with clear, trackable reports.</p>
            <ul class="auth-benefits"><li><span>✓</span>Report community concerns in one place</li><li><span>✓</span>Follow progress from submission to resolution</li><li><span>✓</span>Help staff see urgent needs sooner</li></ul>
        </div>
        <div class="auth-brand-footer">A safer, more responsive Barangay Talon.</div>
        <span class="decor decor-one"></span><span class="decor decor-two"></span>
    </section>
    <section class="auth-form-panel"><div class="auth-card">@yield('content')@if (session('success'))<div class="flash flash-success auth-flash">{{ session('success') }}</div>@endif</div><p class="auth-privacy">Your information is handled by authorized barangay staff.</p></section>
</main>
<script src="{{ asset('js/bayanalert.js') }}" defer></script>
</body>
</html>