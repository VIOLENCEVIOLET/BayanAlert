@extends('layouts.app')
@section('title', 'Report details')
@section('pageTitle', 'Report details')
@section('content')
<div class="page-intro">
    <div>
        <a class="text-link" href="{{ $isAdmin ? route('admin.index') : route('reports.index') }}">&larr; Back to {{ $isAdmin ? 'admin console' : 'my reports' }}</a>
        <h2 class="detail-title">{{ $report->subject }}</h2>
        <p>{{ $report->reference_code }} · {{ $report->category }}</p>
    </div>
    <div class="detail-badges">
        <span class="status-pill {{ $report->status->badgeClass() }}">{{ $report->status->label() }}</span>
        @include('partials.age-badge')
    </div>
</div>

@if ($report->trashed())
    <div class="flash flash-error" role="status">
        <strong>This report is in the deleted archive.</strong> It is hidden from residents and listings until restored.
        @if ($isAdmin)
            <form method="POST" action="{{ route('admin.reports.restore', $report) }}" class="inline-form">@csrf @method('PATCH')<button class="button button-small button-outline" type="submit">Restore report</button></form>
        @endif
    </div>
@endif

<div class="detail-grid">
    <div class="side-stack">
        <section class="panel">
            <div class="panel-heading">
                <div><span class="eyebrow">REPORT DESCRIPTION</span><h2>What happened</h2></div>
                <span class="priority-pill {{ $report->priority->badgeClass() }}">{{ $report->priority->label() }} priority</span>
            </div>
            <p class="report-description">{{ $report->description }}</p>
            <div class="detail-meta-grid">
                <div><small>CATEGORY</small><strong>{{ $report->category }}</strong></div>
                <div><small>SUBMITTED</small><strong>{{ $report->created_at->format('M j, Y · g:i A') }}</strong></div>
                <div><small>LOCATION</small><strong>{{ $report->purok ?: '—' }}, {{ $report->barangay }}, {{ $report->municipality }}</strong></div>
                <div><small>LANDMARK</small><strong>{{ $report->landmark ?: 'Not provided' }}</strong></div>
                @if ($isAdmin)
                    <div><small>REPORTER</small><strong>{{ $report->is_anonymous ? 'Anonymous to report listings · '.$report->user->name.' (staff view)' : $report->user->name }}</strong></div>
                    <div><small>RESIDENT ADDRESS</small><strong>{{ $report->user->address ?: 'Not provided' }}</strong></div>
                    @if ($report->user->valid_id_photo_path)
                        <div><small>VALID GOVERNMENT ID</small><strong><a class="text-link" href="{{ route('admin.users.identity-document', $report->user) }}" target="_blank" rel="noopener">View Valid Government ID</a></strong></div>
                    @endif
                @endif
            </div>
        </section>

        @if ($report->photos->isNotEmpty())
            <section class="panel">
                <div class="panel-heading"><div><span class="eyebrow">ATTACHMENTS</span><h2>Photos</h2></div><small class="muted">Click to enlarge</small></div>
                <div class="photo-grid">
                    @foreach ($report->photos as $photo)
                        <a href="{{ route('reports.photos.show', $photo) }}" data-lightbox aria-label="Enlarge photo"><img src="{{ route('reports.photos.show', $photo) }}" alt="Photo attached to report"></a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($canCancel && ! $report->trashed())
            <section class="panel cancellation-panel">
                <strong>Withdrawing this complaint?</strong>
                <p>You can cancel it while it is awaiting review or in progress. The cancellation will be added to its status history.</p>
                <form action="{{ route('reports.cancel', $report) }}" method="POST" data-confirm="Cancel this complaint? This cannot be undone.">
                    @csrf @method('PATCH')
                    <button class="button button-danger" type="submit">Cancel complaint</button>
                </form>
            </section>
        @endif

        @if ($isAdmin && ! $report->trashed())
            <section class="panel">
                <div class="panel-heading"><div><span class="eyebrow">STAFF ACTION</span><h2>Update this report</h2></div></div>
                <form action="{{ route('admin.reports.status', $report) }}" method="POST" class="stack-form">
                    @csrf @method('PATCH')
                    <div class="field-grid">
                        <div>
                            <label class="field-label" for="status">Status</label>
                            <select class="input" id="status" name="status" required>
                                @foreach (\App\Enums\ReportStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected($report->status === $status)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="field-label" for="priority">Priority</label>
                            <select class="input" id="priority" name="priority" required>
                                @foreach (\App\Enums\ReportPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}" @selected($report->priority === $priority)>{{ $priority->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="field-label" for="note">Update for resident <span class="muted">(optional)</span></label>
                    <textarea class="input textarea" id="note" name="note" rows="3" maxlength="1000" placeholder="Share what staff did or what happens next."></textarea>
                    <button class="button button-primary" type="submit">Save update</button>
                </form>
            </section>
            <section class="panel danger-panel">
                <div class="panel-heading"><div><span class="eyebrow">DANGER ZONE</span><h2>Remove this report</h2></div></div>
                <p class="muted">Deleted reports move to the deleted archive and can be restored later.</p>
                <form action="{{ route('admin.reports.destroy', $report) }}" method="POST" data-confirm="Move this report to the deleted archive?">
                    @csrf @method('DELETE')
                    <button class="button button-danger" type="submit">Delete report</button>
                </form>
            </section>
        @endif
    </div>

    <aside class="side-stack">
        <section class="panel timeline-panel">
            <span class="eyebrow">REPORT PROGRESS</span><h2>Status history</h2>
            <ol class="timeline">
                @foreach ($report->updates->sortBy('created_at') as $update)
                    <li class="timeline-item"><span class="timeline-dot"></span>
                        <div>
                            <span class="status-pill {{ $update->status_badge_class }}">{{ $update->status_label }}</span>
                            <small>{{ $update->created_at->format('M j, Y · g:i A') }}</small>
                            @if ($update->note)<p>{{ $update->note }}</p>@endif
                            @if ($isAdmin && $update->user)<small>Updated by {{ $update->user->name }}</small>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
        <section class="guidance-card">
            <strong>Need to add information?</strong>
            <p>Use the message thread below or contact the barangay through an official, verified channel with your reference code.</p>
            <span class="reference-code">{{ $report->reference_code }}</span>
        </section>
    </aside>
</div>

<section class="panel messages-panel" id="messages">
    <div class="panel-heading">
        <div><span class="eyebrow">CONVERSATION</span><h2>Messages</h2></div>
        <small class="muted">{{ $report->messages->count() }} message(s)</small>
    </div>
    @if ($report->messages->isEmpty())
        <p class="muted">No messages yet. Use this thread for questions or extra details about the report.</p>
    @else
        <ul class="message-thread">
            @foreach ($report->messages as $message)
                <li class="message {{ $message->user?->isAdmin() ? 'from-staff' : 'from-resident' }}">
                    <div class="message-head">
                        <strong>{{ $message->user?->name ?? 'Account removed' }}</strong>
                        <span class="message-role">{{ $message->user?->isAdmin() ? 'Barangay staff' : 'Resident' }}</span>
                        <span class="message-time">{{ $message->created_at->format('M j, Y · g:i A') }}</span>
                    </div>
                    <p>{{ $message->body }}</p>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($canReply && ! $report->trashed())
        <form class="stack-form message-form" action="{{ route('reports.messages.store', $report) }}" method="POST">
            @csrf
            <label class="field-label" for="messageBody">Add a message</label>
            <textarea class="input textarea" id="messageBody" name="body" rows="3" maxlength="2000" required placeholder="Ask a question or add details..."></textarea>
            @error('body')<p class="field-error">{{ $message }}</p>@enderror
            <button class="button button-primary" type="submit">Send message</button>
        </form>
    @endif
</section>
@endsection
