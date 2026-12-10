@extends('layouts.auth')
@section('title', 'Create account')
@section('content')
    <div class="form-heading"><span class="eyebrow">JOIN YOUR COMMUNITY</span><h2>Create a resident account</h2><p>Register to submit reports and follow their progress.</p></div>
    <form action="{{ route('register.store') }}" method="POST" enctype="multipart/form-data" class="stack-form">
        @csrf
        <label class="field-label" for="name">Full name</label>
        <input class="input" id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120" placeholder="Your full name">
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="phone">Mobile number <span class="muted">(optional)</span></label>
        <input class="input" id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" placeholder="09XX XXX XXXX">
        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="address">Home address</label>
        <textarea class="input textarea" id="address" name="address" rows="3" autocomplete="street-address" required maxlength="500" placeholder="House number, street or purok, barangay, municipality">{{ old('address') }}</textarea>
        @error('address')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="valid_id_photo">Upload Valid Government ID</label>
        <input class="input" id="valid_id_photo" type="file" name="valid_id_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
        <p class="field-hint">JPG, PNG or WebP, up to 10 MB. The uploaded file is stored privately and can be viewed only by authorized staff.</p>
        @error('valid_id_photo')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="email">Email address</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" data-email-charset pattern="[A-Za-z0-9@._\-]+" title="Use letters, numbers, and @ . _ - only" placeholder="name@example.com">
        <p class="field-hint">Letters, numbers and @ . _ - only.</p>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
        <fieldset class="radio-fieldset">
            <legend class="field-label">Security question</legend>
            <p class="field-hint">Used to recover your account if you forget your password.</p>
            @foreach (config('bayanalert.security_questions') as $key => $question)
                <label class="radio-row"><input type="radio" name="security_question" value="{{ $key }}" @checked(old('security_question') === $key) required><span>{{ $question }}</span></label>
            @endforeach
            @error('security_question')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>
        <label class="field-label" for="security_answer">Your answer</label>
        <input class="input" id="security_answer" name="security_answer" value="{{ old('security_answer') }}" autocomplete="off" required maxlength="255" placeholder="Answer the question you chose">
        <p class="field-hint">Answers ignore letter case, spaces and punctuation.</p>
        @error('security_answer')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="password">Password</label>
        <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8" placeholder="At least 8 characters">
        <label class="field-label" for="password_confirmation">Confirm password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" placeholder="Type your password again">
        @error('password')<p class="field-error">{{ $message }}</p>@enderror
        <button class="button button-primary button-full" type="submit">Create account <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
@endsection