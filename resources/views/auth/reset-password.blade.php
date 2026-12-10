@extends('layouts.auth')
@section('title', 'Reset password')
@section('content')
    <div class="form-heading"><span class="eyebrow">ACCOUNT RECOVERY</span><h2>Answer your security question</h2><p>Resetting the password for <strong>{{ $email }}</strong>.</p></div>
    <form action="{{ route('password.update') }}" method="POST" class="stack-form">
        @csrf
        <div class="security-prompt">
            <span class="field-label">Security question</span>
            <strong>{{ $question ?? 'No security question is set for this account. Contact barangay staff.' }}</strong>
        </div>
        @if ($question)
            <label class="field-label" for="security_answer">Your answer</label>
            <input class="input" id="security_answer" name="security_answer" autocomplete="off" required maxlength="255" autofocus>
            <p class="field-hint">Answers ignore letter case, spaces and punctuation.</p>
            @error('security_answer')<p class="field-error">{{ $message }}</p>@enderror
            <label class="field-label" for="password">New password</label>
            <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8" placeholder="At least 8 characters">
            <label class="field-label" for="password_confirmation">Confirm new password</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" placeholder="Enter the new password again">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
            <button class="button button-primary button-full" type="submit">Reset password</button>
        @endif
    </form>
    <p class="auth-switch"><a href="{{ route('password.request') }}">Use a different email</a></p>
@endsection
