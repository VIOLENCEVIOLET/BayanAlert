@extends('layouts.app')
@section('title', 'Submit a report')
@section('pageTitle', 'Submit a report')
@section('content')
<div class="page-intro"><div><span class="eyebrow">HELP YOUR BARANGAY RESPOND</span><h2>Tell us about a concern</h2><p>Include the exact location and what happened. Staff will review your report.</p></div><a class="text-link" href="{{ route('reports.index') }}">&larr; Back to my reports</a></div>
<div class="report-form-layout">
<form class="panel report-form" action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <section class="form-section">
        <span class="step-label"><b>1</b> COMPLAINT TYPE</span>
        <label class="field-label" for="category">Complaint type</label>
        <select class="input" id="category" name="category" required>
            <option value="">Choose a complaint type</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        @error('category')<p class="field-error">{{ $message }}</p>@enderror
        <div id="specificComplaintGroup">
            <label class="field-label" for="subject">Specific complaint</label>
            <select class="input" id="subject" name="subject" disabled>
                <option value="">Choose a complaint type first</option>
            </select>
            @error('subject')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div id="otherSubjectGroup" @if(old('category') !== 'Other') hidden @endif>
            <label class="field-label" for="other_subject">Describe the issue</label>
            <textarea class="input textarea" id="other_subject" name="other_subject" rows="3" maxlength="140" placeholder="Briefly describe the complaint">{{ old('other_subject') }}</textarea>
            @error('other_subject')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="priority-preview-wrap"><span class="field-label">Urgency</span><span id="priorityPreview" class="priority-pill priority-medium" aria-live="polite">Set automatically from your complaint</span></div>
        <p class="field-hint">Urgency is assigned automatically. Accidents, active threats, fires, and natural hazards are marked urgent.</p>
    </section>
    <section class="form-section">
        <span class="step-label"><b>2</b> ADD DETAILS</span>
        <label class="field-label" for="description">Additional details</label>
        <textarea class="input textarea" id="description" name="description" rows="5" required maxlength="4000" placeholder="Add when it happened, the exact situation, and who or what may be affected.">{{ old('description') }}</textarea>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </section>
    <section class="form-section">
        <span class="step-label"><b>3</b> WHERE IS IT LOCATED?</span>
        <div class="field-grid">
            <div>
                <label class="field-label" for="municipality">Municipality</label>
                <select class="input" id="municipality" name="municipality" required>
                    <option value="">Choose a municipality</option>
                    @foreach ($municipalities as $municipality)
                        <option value="{{ $municipality }}" @selected(old('municipality', 'Amadeo, Cavite') === $municipality)>{{ $municipality }}</option>
                    @endforeach
                    <option value="Other" @selected(old('municipality') === 'Other')>Other</option>
                </select>
                @error('municipality')<p class="field-error">{{ $message }}</p>@enderror
                <div id="otherMunicipalityGroup" @if(old('municipality') !== 'Other') hidden @endif>
                    <label class="field-label" for="other_municipality">Specify municipality</label>
                    <input class="input" id="other_municipality" name="other_municipality" value="{{ old('other_municipality') }}" maxlength="100">
                    @error('other_municipality')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="field-label" for="barangay">Barangay</label>
                <select class="input" id="barangay" name="barangay" required>
                    <option value="">Choose a barangay</option>
                    @foreach ($barangays as $barangay)
                        <option value="{{ $barangay }}" @selected(old('barangay', 'Talon') === $barangay)>{{ $barangay }}</option>
                    @endforeach
                    <option value="Other" @selected(old('barangay') === 'Other')>Other</option>
                </select>
                @error('barangay')<p class="field-error">{{ $message }}</p>@enderror
                <div id="otherBarangayGroup" @if(old('barangay') !== 'Other') hidden @endif>
                    <label class="field-label" for="other_barangay">Specify barangay</label>
                    <input class="input" id="other_barangay" name="other_barangay" value="{{ old('other_barangay') }}" maxlength="100">
                    @error('other_barangay')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div><label class="field-label" for="purok">Purok / Sitio <span class="muted">(optional)</span></label><input class="input" id="purok" name="purok" value="{{ old('purok') }}" maxlength="100" placeholder="Purok 3">@error('purok')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div>
                <label class="field-label" for="landmark">Landmark <span class="muted">(optional)</span></label>
                <select class="input" id="landmark" name="landmark">
                    <option value="">Choose a landmark</option>
                    @foreach ($landmarks as $landmark)
                        <option value="{{ $landmark }}" @selected(old('landmark') === $landmark)>{{ $landmark }}</option>
                    @endforeach
                    <option value="Other" @selected(old('landmark') === 'Other')>Other</option>
                </select>
                @error('landmark')<p class="field-error">{{ $message }}</p>@enderror
                <div id="otherLandmarkGroup" @if(old('landmark') !== 'Other') hidden @endif>
                    <label class="field-label" for="other_landmark">Specify landmark</label>
                    <input class="input" id="other_landmark" name="other_landmark" value="{{ old('other_landmark') }}" maxlength="180" placeholder="Describe a nearby landmark">
                    @error('other_landmark')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </section>
    <section class="form-section">
        <span class="step-label"><b>4</b> ADD PHOTOS <span class="muted">(OPTIONAL)</span></span>
        <label class="upload-box" for="photos"><span class="upload-icon">↑</span><strong>Choose photos or drag them here</strong><small>PNG, JPG or WebP · up to 10 MB each · maximum 4 photos</small><input id="photos" type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple></label>
        @error('photos')<p class="field-error">{{ $message }}</p>@enderror
        @error('photos.*')<p class="field-error">{{ $message }}</p>@enderror
        <div class="photo-preview" id="photoPreview" aria-live="polite"></div>
    </section>
    <section class="form-section preferences-section">
        <label class="checkbox-line"><input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous', $defaults['is_anonymous']))><span><strong>Submit anonymously</strong><small>Your name is hidden from the report queue. Authorized staff can still see your account for follow-up.</small></span></label>
        <label class="checkbox-line"><input type="checkbox" name="wants_sms_updates" value="1" @checked(old('wants_sms_updates', $defaults['wants_sms_updates']))><span><strong>Request text updates</strong><small>Saved as a preference; SMS delivery is not connected.</small></span></label>
    </section>
    <div class="form-actions"><a class="button button-outline" href="{{ route('dashboard') }}">Cancel</a><button class="button button-primary" type="submit">Submit report <span aria-hidden="true">→</span></button></div>
</form>
<aside class="side-stack form-side">
    <section class="panel guidance-panel"><span class="eyebrow">WHAT HAPPENS NEXT</span><h2>Your report goes to</h2>
        <div class="destination"><span class="destination-icon">⌂</span><span><strong>Barangay Talon Hall</strong><small>Amadeo, Cavite</small></span></div>
        <div class="destination"><span class="destination-icon">◷</span><span><strong>Staff review</strong><small>Updates appear in My Reports</small></span></div>
        <div class="destination"><span class="destination-icon">◇</span><span><strong>Your data</strong><small>Visible to authorized staff</small></span></div>
    </section>
    <section class="panel tips-panel"><span class="eyebrow">HELP STAFF RESPOND</span><h2>Tips for a useful report</h2><ul class="check-list"><li>Give the exact location</li><li>Attach a clear, recent photo</li><li>Describe when it started</li></ul></section>
    <section class="emergency-panel"><span class="eyebrow">IMMEDIATE DANGER?</span><p>BayanAlert does not dispatch emergency responders. Contact an appropriate emergency service using a number verified by your barangay.</p></section>
</aside>
</div>
@endsection
@push('scripts')
<script>
(function () {
    const categoryInput = document.getElementById('category');
    const specificComplaintGroup = document.getElementById('specificComplaintGroup');
    const subjectInput = document.getElementById('subject');
    const otherSubjectGroup = document.getElementById('otherSubjectGroup');
    const otherSubjectInput = document.getElementById('other_subject');
    const priorityPreview = document.getElementById('priorityPreview');
    const complaintsByType = @js($specificComplaints);
    const prioritiesByType = @js($specificComplaintPriorities);
    const oldSubject = @js(old('subject'));
    const photoInput = document.getElementById('photos');
    const photoPreview = document.getElementById('photoPreview');
    const otherFields = [
        ['municipality', 'otherMunicipalityGroup', 'other_municipality'],
        ['barangay', 'otherBarangayGroup', 'other_barangay'],
        ['landmark', 'otherLandmarkGroup', 'other_landmark']
    ];
    function updateOtherFields() {
        otherFields.forEach(function (field) {
            const select = document.getElementById(field[0]);
            const group = document.getElementById(field[1]);
            const input = document.getElementById(field[2]);
            const visible = select.value === 'Other';
            group.hidden = !visible;
            input.required = visible;
        });
    }
    function updatePriority() {
        const category = categoryInput.value;
        const specificComplaint = subjectInput.value;
        const priority = category === 'Other'
            ? 'medium'
            : ((prioritiesByType[category] || {})[specificComplaint] || 'medium');
        const hasSelection = category === 'Other' || Boolean(specificComplaint);
        priorityPreview.className = 'priority-pill priority-' + priority;
        priorityPreview.textContent = hasSelection
            ? 'Urgency: ' + priority.charAt(0).toUpperCase() + priority.slice(1)
            : 'Choose a specific complaint to set urgency';
    }
    function updateComplaintChoices(selectedSubject) {
        const category = categoryInput.value;
        const isOther = category === 'Other';
        const choices = complaintsByType[category] || [];

        specificComplaintGroup.hidden = isOther;
        subjectInput.hidden = isOther;
        subjectInput.disabled = !category || isOther;
        subjectInput.required = Boolean(category) && !isOther;
        otherSubjectGroup.hidden = !isOther;
        otherSubjectInput.required = isOther;

        subjectInput.innerHTML = '<option value="">Choose a specific complaint</option>';
        choices.forEach(function (choice) {
            const option = document.createElement('option');
            option.value = choice;
            option.textContent = choice;
            option.selected = choice === selectedSubject;
            subjectInput.appendChild(option);
        });
        updateOtherFields();
        updatePriority();
    }
    categoryInput.addEventListener('change', function () { updateComplaintChoices(''); });
    subjectInput.addEventListener('change', updatePriority);
    otherSubjectInput.addEventListener('input', updatePriority);
    otherFields.forEach(function (field) { document.getElementById(field[0]).addEventListener('change', updateOtherFields); });
    updateComplaintChoices(oldSubject);
    photoInput.addEventListener('change', function () {
        const count = photoInput.files.length;
        photoPreview.textContent = count ? count + ' photo' + (count === 1 ? '' : 's') + ' selected.' : '';
    });
})();
</script>
@endpush
