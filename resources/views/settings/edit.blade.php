@extends('layouts.app')
@section('title', 'Settings')
@section('pageTitle', 'Settings')
@section('content')
@php($user = auth()->user())
<div class="page-intro">
    <div><span class="eyebrow">YOUR ACCOUNT</span><h2>Settings</h2><p>Defaults, notifications, and account security.</p></div>
    <a class="button button-outline" href="{{ route('profile.edit') }}">Back to profile</a>
</div>

<div class="settings-grid">
    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">REPORT DEFAULTS</span><h2>Default report preferences</h2><p class="muted">Applied to new reports and to the alerts you receive.</p></div></div>
        <form action="{{ route('settings.preferences.update') }}" method="POST" class="stack-form">
            @csrf
            @method('PUT')
            <label class="switch-row">
                <span><strong>Submit reports anonymously by default</strong><small>Your name stays hidden from the report queue unless you change it per report.</small></span>
                <input type="checkbox" name="default_is_anonymous" value="1" @checked(old('default_is_anonymous', $user->default_is_anonymous))>
            </label>
            <label class="switch-row">
                <span><strong>Request text updates by default</strong><small>Saved on each new report as a preference; SMS delivery is not connected.</small></span>
                <input type="checkbox" name="default_wants_sms_updates" value="1" @checked(old('default_wants_sms_updates', $user->default_wants_sms_updates))>
            </label>
            <label class="switch-row">
                <span><strong>Notify me when a status or priority changes</strong><small>In-app notifications for your reports.</small></span>
                <input type="checkbox" name="notify_status_changes" value="1" @checked(old('notify_status_changes', $user->notify_status_changes))>
            </label>
            <label class="switch-row">
                <span><strong>Notify me when someone replies</strong><small>Replies in a report's message thread.</small></span>
                <input type="checkbox" name="notify_replies" value="1" @checked(old('notify_replies', $user->notify_replies))>
            </label>
            <button class="button button-primary" type="submit">Save preferences</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">SECURITY</span><h2>Change password</h2><p class="muted">Confirm your current password and answer your security question.</p></div></div>
        <form action="{{ route('settings.password.update') }}" method="POST" class="stack-form">
            @csrf
            @method('PUT')
            <label class="field-label" for="current_password">Current password</label>
            <input class="input" id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            @error('current_password')<p class="field-error">{{ $message }}</p>@enderror

            @if ($question = $user->securityQuestionText())
                <div class="security-prompt"><span class="field-label">Security question</span><strong>{{ $question }}</strong></div>
                <label class="field-label" for="security_answer">Your answer</label>
                <input class="input" id="security_answer" name="security_answer" autocomplete="off" required maxlength="255" placeholder="Answer your security question">
                @error('security_answer')<p class="field-error">{{ $message }}</p>@enderror
            @endif

            <label class="field-label" for="new_password">New password</label>
            <input class="input" id="new_password" type="password" name="password" autocomplete="new-password" required minlength="8" placeholder="At least 8 characters">
            <label class="field-label" for="password_confirmation">Confirm new password</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
            <button class="button button-primary" type="submit">Update password</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">RECOVERY</span><h2>Security question</h2><p class="muted">Used to recover your account if you forget your password.</p></div></div>
        <div class="security-prompt">
            <span class="field-label">Current question</span>
            <strong>{{ $user->securityQuestionText() ?? 'No security question set' }}</strong>
        </div>
        <form action="{{ route('settings.security-question.update') }}" method="POST" class="stack-form">
            @csrf
            @method('PUT')
            @if ($user->securityQuestionText())
                <label class="field-label" for="old_answer">Answer to your current question</label>
                <input class="input" id="old_answer" name="old_answer" autocomplete="off" required maxlength="255">
                @error('old_answer')<p class="field-error">{{ $message }}</p>@enderror
            @endif
            <label class="field-label" for="security_question">New security question</label>
            <select class="input" id="security_question" name="security_question" required>
                <option value="">Choose a question</option>
                @foreach (config('bayanalert.security_questions') as $key => $question)
                    <option value="{{ $key }}" @selected(old('security_question', $user->security_question) === $key)>{{ $question }}</option>
                @endforeach
            </select>
            @error('security_question')<p class="field-error">{{ $message }}</p>@enderror
            <label class="field-label" for="security_answer_new">Answer</label>
            <input class="input" id="security_answer_new" name="security_answer" autocomplete="off" required maxlength="255">
            <p class="field-hint">Answers ignore letter case, spaces and punctuation.</p>
            @error('security_answer')<p class="field-error">{{ $message }}</p>@enderror
            <button class="button button-outline" type="submit">Update security question</button>
        </form>
    </section>
</div>
@endsection
