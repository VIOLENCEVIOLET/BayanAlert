@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
    <div class="form-heading"><span class="eyebrow">ACCOUNT RECOVERY</span><h2>Forgot your password?</h2><p>Enter the email address on your account. We will show the security question you chose when you signed up.</p></div>
    <form action="{{ route('password.email') }}" method="POST" class="stack-form">
        @csrf
        <label class="field-label" for="email">Email address</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" data-email-charset required autofocus placeholder="name@example.com">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
        <button class="button button-primary button-full" type="submit">Continue</button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">&larr; Back to sign in</a></p>
@endsection
