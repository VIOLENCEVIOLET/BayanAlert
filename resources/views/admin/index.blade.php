@extends('layouts.app')
@section('title', 'Admin console')
@section('pageTitle', 'Admin console')
@section('content')
<div class="page-intro">
    <div><span class="eyebrow">BARANGAY TALON · AMADEO</span><h2>Report progress &amp; records</h2><p>Track each submission from filing to completion and keep a dated record.</p></div>
    <span class="admin-indicator"><span class="online-dot"></span> Staff view</span>
</div>

<section class="stats-grid admin-stats tracking-stats" aria-label="Summary">
    <article class="stat-card"><span class="stat-icon blue">▤</span><span class="stat-label">All filed reports</span><strong>{{ $stats['total_records'] }}</strong><small>Archived records</small></article>
    <article class="stat-card"><span class="stat-icon orange">＋</span><span class="stat-label">Submitted this month</span><strong>{{ $stats['new_this_month'] }}</strong><small>{{ now()->format('F Y') }}</small></article>
    <article class="stat-card"><span class="stat-icon blue">◷</span><span class="stat-label">In progress</span><strong>{{ $stats['in_progress'] }}</strong><small>Awaiting review or being processed</small></article>
    <article class="stat-card"><span class="stat-icon green">✓</span><span class="stat-label">Completed cases</span><strong>{{ $stats['completed'] }}</strong><small>Resolved reports</small></article>
    <article class="stat-card"><span class="stat-icon red">×</span><span class="stat-label">Cancelled by resident</span><strong>{{ $stats['cancelled_by_user'] }}</strong><small>Withdrawn by the reporter</small></article>
</section>

@if ($pendingAccounts->isNotEmpty())
    <section class="panel section-panel approval-panel" id="approvals">
        <div class="section-heading">
            <div><span class="eyebrow">ACCOUNT APPROVALS</span><h2>{{ $pendingAccounts->count() }} account(s) waiting</h2><p class="muted">Check the profile details and the Valid Government ID before approving.</p></div>
        </div>
        <ul class="approval-list">
            @foreach ($pendingAccounts as $account)
                <li class="approval-row">
                    <div class="approval-profile">
                        <strong>{{ $account->name }}</strong>
                        <span>{{ $account->email }}</span>
                        <span>{{ $account->phone ?: 'No mobile number' }} · {{ $account->address ?: 'No address provided' }}</span>
                        <span class="muted">Registered {{ $account->created_at->format('M j, Y · g:i A') }}</span>
                    </div>
                    <div class="approval-actions">
                        @if ($account->valid_id_photo_path)
                            <a class="button button-small button-outline" href="{{ route('admin.users.identity-document', $account) }}" target="_blank" rel="noopener">View Valid Government ID</a>
                        @else
                            <span class="muted">No Valid Government ID uploaded</span>
                        @endif
                        <form method="POST" action="{{ route('admin.users.approve', $account) }}">@csrf @method('PATCH')<button class="button button-small button-primary" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('admin.users.reject', $account) }}" data-confirm="Reject {{ $account->name }}? They will not be able to sign in.">@csrf @method('PATCH')<button class="button button-small button-danger" type="submit">Reject</button></form>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($needsAttention->isNotEmpty())
    <section class="panel section-panel attention-panel">
        <div class="section-heading">
            <div><span class="eyebrow">NEEDS ATTENTION</span><h2>{{ $stats['needs_attention'] }} report(s) need a look</h2><p class="muted">Urgent open cases, or reports waiting more than {{ config('bayanalert.attention_days', 3) }} days for review.</p></div>
            <a class="text-link" href="{{ route('admin.index', ['sort' => 'priority']) }}">Sort by priority</a>
        </div>
        <ul class="attention-list">
            @foreach ($needsAttention as $report)
                <li class="attention-row">
                    <span class="priority-pill {{ $report->priority->badgeClass() }}">{{ $report->priority->label() }}</span>
                    <a class="attention-title" href="{{ route('reports.show', $report) }}">{{ $report->subject }}</a>
                    <span class="attention-meta">{{ $report->reference_code }} · {{ $report->is_anonymous ? 'Anonymous' : ($report->user?->name ?? 'Account removed') }}</span>
                    <span class="attention-age {{ $report->isAwaitingReviewTooLong((int) config('bayanalert.attention_days', 3)) ? 'overdue' : '' }}">{{ $report->created_at->diffForHumans() }}</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<section class="panel section-panel">
    <div class="section-heading">
        <div><span class="eyebrow">SUBMISSION TRACKING</span><h2>Monthly intake</h2><p class="muted">Reports counted by filing month. Select a month to filter the archive.</p></div>
        <a class="text-link" href="{{ route('admin.reports.export') }}">Export full archive</a>
    </div>
    @php($maxMonth = max(1, $monthlyCounts->max('received')))
    <div class="month-bars">
        @foreach ($monthlyCounts as $month)
            <a class="month-bar-row" href="{{ $month['date_from'] ? route('admin.index', ['date_from' => $month['date_from'], 'date_to' => $month['date_to']]) : route('admin.index') }}">
                <span class="month-bar-label">{{ $month['label'] }}</span>
                <span class="month-bar-track"><span class="month-bar-fill" style="width: {{ max(4, (int) round($month['received'] / $maxMonth * 100)) }}%"></span></span>
                <span class="month-bar-values"><strong>{{ $month['received'] }}</strong> filed @if ($month['carried'] > 0)<span class="carry-note">+{{ $month['carried'] }} carried</span>@endif · {{ $month['in_progress'] }} open · {{ $month['completed'] }} done · {{ $month['cancelled_by_user'] }} withdrawn</span>
            </a>
        @endforeach
    </div>
    <p class="archive-note">Each month displays at most 50 reports; any overflow is carried into the next month so every report stays visible.</p>
</section>

<section class="panel section-panel">
    <div class="section-heading">
        <div><span class="eyebrow">REPORT ARCHIVE</span><h2>Filed report records</h2></div>
        <a class="text-link" href="{{ route('admin.reports.export', request()->except('page')) }}">Export filtered archive</a>
    </div>

    @php($caseFilters = request()->except(['page', 'status', 'case_group']))
    <nav class="case-tabs" aria-label="Report case groups">
        <a class="case-tab {{ empty($filters['case_group']) ? 'active' : '' }}" href="{{ route('admin.index', $caseFilters) }}">All records <span>{{ $stats['total_records'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'in_progress' ? 'active' : '' }}" href="{{ route('admin.index', array_merge($caseFilters, ['case_group' => 'in_progress'])) }}">In-progress cases <span>{{ $stats['in_progress'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'completed' ? 'active' : '' }}" href="{{ route('admin.index', array_merge($caseFilters, ['case_group' => 'completed'])) }}">Completed cases <span>{{ $stats['completed'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'cancelled_by_user' ? 'active' : '' }}" href="{{ route('admin.index', array_merge($caseFilters, ['case_group' => 'cancelled_by_user'])) }}">Cancelled by resident <span>{{ $stats['cancelled_by_user'] }}</span></a>
    </nav>

    <form class="filter-panel" method="GET" action="{{ route('admin.index') }}" data-auto-filter>
        <div class="filter-quick">
            <span class="filter-label">Quick range</span>
            <div class="preset-row">
                <button class="preset" type="button" data-preset="today">Today</button>
                <button class="preset" type="button" data-preset="7d">7 days</button>
                <button class="preset" type="button" data-preset="30d">30 days</button>
                <button class="preset" type="button" data-preset="month">This month</button>
            </div>
        </div>
        <div class="filter-options">
            <span class="filter-label">Refine</span>
            <div class="filter-grid">
                <div class="filter-field filter-field-wide">
                    <label class="field-label" for="reportSearch">Search</label>
                    <input class="input search-input" id="reportSearch" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Reference, complaint, details or resident">
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminStatus">Status</label>
                    <select class="input filter-select" id="adminStatus" name="status">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\ReportStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminCaseGroup">Case group</label>
                    <select class="input filter-select" id="adminCaseGroup" name="case_group">
                        <option value="">All case groups</option>
                        <option value="in_progress" @selected(($filters['case_group'] ?? '') === 'in_progress')>In-progress cases</option>
                        <option value="completed" @selected(($filters['case_group'] ?? '') === 'completed')>Completed cases</option>
                        <option value="cancelled_by_user" @selected(($filters['case_group'] ?? '') === 'cancelled_by_user')>Cancelled by resident</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminDateFrom">From</label>
                    <input class="input filter-date" id="adminDateFrom" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminDateTo">To</label>
                    <input class="input filter-date" id="adminDateTo" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminSort">Sort by</label>
                    <select class="input filter-select" id="adminSort" name="sort">
                        <option value="">Urgent &amp; aging first</option>
                        <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest first</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
                        <option value="priority" @selected(($filters['sort'] ?? '') === 'priority')>Priority</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="field-label" for="adminTrashed">Archive</label>
                    <select class="input filter-select" id="adminTrashed" name="trashed">
                        <option value="">Active records</option>
                        <option value="1" @selected(! empty($filters['trashed']))>Deleted archive</option>
                    </select>
                </div>
            </div>
        </div>
        <noscript><button class="button button-outline" type="submit">Apply filters</button></noscript>
    </form>
    @include('partials.active-filters')

    @unless ($reports->isEmpty())
        <form id="bulkForm" class="bulk-bar" method="POST" action="{{ route('admin.reports.bulk') }}">
            @csrf
            @method('PATCH')
            <span class="bulk-count" data-bulk-count>0 selected</span>
            <select class="input filter-select" name="action" data-bulk-action aria-label="Bulk action">
                <option value="in_progress">Mark in progress</option>
                <option value="resolved">Mark resolved</option>
                <option value="cancelled">Cancel reports</option>
                <option value="delete">Delete reports</option>
            </select>
            <input class="input bulk-note" name="note" maxlength="1000" placeholder="Optional note for residents">
            <button class="button button-outline" type="submit">Apply to selected</button>
        </form>
    @endunless

    <div class="results-meta results-meta-row">
        <p class="archive-result-count">Showing {{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }} reports</p>
        @include('partials.page-selector', ['paginator' => $reports, 'id' => 'admin'])
    </div>
    @if ($reports->isEmpty())
        <div class="empty-state"><span class="empty-icon">✓</span><h3>No reports match</h3><p>Try changing the filters.</p></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr>
                <th class="check-cell"><input class="row-check" type="checkbox" data-bulk-all aria-label="Select all reports"></th>
                <th>Report</th><th>Location</th><th>Priority</th><th>Status</th><th>Resident</th><th>Filed at</th><th>Last update</th><th></th>
            </tr></thead>
            <tbody>
            @foreach ($reports as $report)
                @php($lastUpdate = $report->updates->first())
                <tr class="{{ $report->trashed() ? 'row-trashed' : '' }}">
                    <td class="check-cell"><input class="row-check" type="checkbox" data-bulk-item form="bulkForm" name="report_ids[]" value="{{ $report->id }}" aria-label="Select {{ $report->reference_code }}"></td>
                    <td><a class="table-title" href="{{ route('reports.show', $report) }}">{{ $report->subject }}</a><small class="table-sub">{{ $report->reference_code }} · {{ $report->category }}</small></td>
                    <td>{{ $report->purok ?: $report->barangay }}<small class="table-sub">{{ $report->municipality }}</small></td>
                    <td><span class="priority-pill {{ $report->priority->badgeClass() }}">{{ $report->priority->label() }}</span></td>
                    <td>
                        <span class="status-pill {{ $report->status->badgeClass() }}">{{ $report->status->label() }}</span>
                        @if ($report->status === \App\Enums\ReportStatus::Cancelled && $report->cancelled_by_resident)<small class="table-sub">Cancelled by resident</small>@endif
                        @if ($report->trashed())<small class="table-sub">Deleted</small>@endif
                    </td>
                    <td>{{ $report->is_anonymous ? 'Anonymous' : ($report->user?->name ?? 'Account removed') }}</td>
                    <td>{{ $report->created_at->format('M j, Y') }} @include('partials.age-badge')<small class="table-sub">{{ $report->created_at->format('g:i A') }}</small></td>
                    <td>{{ $lastUpdate?->created_at?->format('M j, Y') ?? 'No update' }}@if($lastUpdate)<small class="table-sub">{{ $lastUpdate->created_at->format('g:i A') }}</small>@endif</td>
                    <td class="table-actions">
                        @if ($report->trashed())
                            <form method="POST" action="{{ route('admin.reports.restore', $report) }}">@csrf @method('PATCH')<button class="button button-small button-outline" type="submit">Restore</button></form>
                        @else
                            <a class="button button-small button-outline" href="{{ route('reports.show', $report) }}">Open</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="pagination-wrap">{{ $reports->links() }}</div>
    @endif
</section>
@endsection
