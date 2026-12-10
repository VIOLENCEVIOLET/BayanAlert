@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
    <div class="form-heading"><span class="eyebrow">WELCOME BACK</span><h2>Sign in to BayanAlert</h2><p>Use your resident or barangay staff account to continue.</p></div>
    <form action="{{ route('login.store') }}" method="POST" class="stack-form">
        @csrf
        <label class="field-label" for="email">Email address</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" data-email-charset required autofocus placeholder="name@example.com">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="password">Password</label>
        <input class="input" id="password" type="password" name="password" autocomplete="current-password" required placeholder="Enter your password">
        @error('password')<p class="field-error">{{ $message }}</p>@enderror
        <p class="auth-forgot"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <label class="checkbox-line remember-line"><input type="checkbox" name="remember" value="1"><span>Remember me on this device</span></label>
        <button class="button button-primary button-full" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">New to BayanAlert? <a href="{{ route('register') }}">Create a resident account</a></p>
    @if (session('account_pending'))
        <div class="modal-overlay" data-modal>
            <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pendingTitle">
                <span class="modal-icon" aria-hidden="true">◷</span>
                <h2 id="pendingTitle">New Account now under review</h2>
                <p>An administrator will review your details and your Valid Government ID. You can sign in once your account is approved.</p>
                <button class="button button-primary button-full" type="button" data-modal-close>Got it</button>
            </div>
        </div>
    @endif
@endsection