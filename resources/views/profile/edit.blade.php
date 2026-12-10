@extends('layouts.app')
@section('title', 'Profile')
@section('pageTitle', 'Profile')
@section('content')
@php($user = auth()->user())
<div class="page-intro">
    <div><span class="eyebrow">YOUR ACCOUNT</span><h2>Profile</h2><p>Your details, photo, and the ID on file.</p></div>
    <a class="button button-outline" href="{{ route('settings.edit') }}">Open settings</a>
</div>

<div class="profile-layout">
    <div class="side-stack">
        <section class="panel">
            <div class="profile-identity">
                <div class="avatar avatar-xl">
                    @if ($user->avatar_path)
                        <img src="{{ route('profile.avatar') }}" alt="">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <h2 class="profile-name">{{ $user->name }}</h2>
                    <p class="muted">{{ $user->email }}</p>
                    <span class="role-pill {{ $user->isAdmin() ? 'role-staff' : '' }}">{{ $user->isAdmin() ? 'Barangay staff' : 'Resident' }}</span>
                </div>
            </div>

            <div class="id-card">
                <div class="id-card-top">
                    <div class="id-card-brand"><span class="brand-mark brand-mark-id">BA</span><span><strong>BayanAlert</strong><small>Barangay Talon · Amadeo</small></span></div>
                    <span class="id-card-type">{{ $user->isAdmin() ? 'STAFF RECORD' : 'RESIDENT RECORD' }}</span>
                </div>
                <dl class="id-card-fields">
                    <div class="id-field-wide"><dt>Full name</dt><dd>{{ $user->name }}</dd></div>
                    <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt>Mobile number</dt><dd>{{ $user->phone ?: 'Not provided' }}</dd></div>
                    <div class="id-field-wide"><dt>Home address</dt><dd>{{ $user->address ?: 'Not provided' }}</dd></div>
                    <div><dt>Member since</dt><dd>{{ $user->created_at->format('M j, Y') }}</dd></div>
                    <div><dt>Account</dt><dd>{{ $user->isAdmin() ? 'Barangay staff' : 'Resident' }}</dd></div>
                </dl>
                <div class="id-card-footer">
                    <span class="id-card-note">Keep your details current so staff can follow up.</span>
                    <span class="reference-code reference-code-dark">ID-{{ str_pad((string) $user->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><span class="eyebrow">DETAILS</span><h2>Edit profile details</h2></div></div>
            <form action="{{ route('profile.update') }}" method="POST" class="stack-form">
                @csrf
                @method('PUT')
                <label class="field-label" for="name">Full name</label>
                <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror

                <label class="field-label" for="phone">Mobile number</label>
                <input class="input" id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" placeholder="09XX XXX XXXX">
                @error('phone')<p class="field-error">{{ $message }}</p>@enderror

                <label class="field-label" for="address">Home address</label>
                <textarea class="input textarea" id="address" name="address" rows="3" required maxlength="500">{{ old('address', $user->address) }}</textarea>
                @error('address')<p class="field-error">{{ $message }}</p>@enderror

                <label class="field-label" for="email">Email address</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" data-email-charset pattern="[A-Za-z0-9@._\-]+" title="Use letters, numbers, and @ . _ - only">
                <p class="field-hint">Letters, numbers and @ . _ - only.</p>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror

                <button class="button button-primary" type="submit">Save details</button>
            </form>
        </section>
    </div>

    <aside class="side-stack">
        <section class="panel">
            <div class="panel-heading"><div><span class="eyebrow">PROFILE PHOTO</span><h2>Avatar</h2></div></div>
            <div class="avatar-preview">
                <div class="avatar avatar-xl">
                    @if ($user->avatar_path)
                        <img src="{{ route('profile.avatar') }}" alt="">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
            </div>
            <form action="{{ route('profile.avatar.update') }}" method="POST" enctype="multipart/form-data" class="stack-form">
                @csrf
                <label class="upload-box upload-box-compact" for="avatar">
                    <span class="upload-icon">↑</span>
                    <strong>Choose a photo</strong>
                    <small>JPG, PNG or WebP · up to 5 MB</small>
                    <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                </label>
                @error('avatar')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button button-primary" type="submit">Save photo</button>
            </form>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><span class="eyebrow">VALID GOVERNMENT ID</span><h2>Valid Government ID</h2></div></div>
            @if ($user->valid_id_photo_path)
                <a class="id-photo-thumb" href="{{ route('profile.identity-document') }}" data-lightbox aria-label="View your Valid Government ID">
                    <img src="{{ route('profile.identity-document') }}" alt="Your Valid Government ID">
                </a>
                <p class="field-hint">A Valid Government ID is on file. Only you and authorized staff can view it.</p>
            @else
                <p class="muted">No Valid Government ID is on file yet.</p>
            @endif
            <form action="{{ route('profile.identity-document.replace') }}" method="POST" enctype="multipart/form-data" class="stack-form">
                @csrf
                <label class="upload-box upload-box-compact" for="valid_id_photo">
                    <span class="upload-icon">↑</span>
                    <strong>{{ $user->valid_id_photo_path ? 'Replace Valid Government ID' : 'Upload Valid Government ID' }}</strong>
                    <small>JPG, PNG or WebP · up to 10 MB</small>
                    <input id="valid_id_photo" type="file" name="valid_id_photo" accept="image/jpeg,image/png,image/webp" required>
                </label>
                @error('valid_id_photo')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button button-outline" type="submit">Save Valid Government ID</button>
            </form>
        </section>
    </aside>
</div>
@endsection
