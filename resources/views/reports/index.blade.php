@extends('layouts.app')
@section('title', 'My reports')
@section('pageTitle', 'My reports')
@section('content')
<div class="page-intro">
    <div><span class="eyebrow">REPORT HISTORY</span><h2>Track your submissions</h2><p>Review your reports, filing times, and the latest updates from barangay staff.</p></div>
    <a class="button button-primary" href="{{ route('reports.create') }}">＋ New report</a>
</div>

<section class="panel section-panel">
    <div class="section-heading">
        <div><span class="eyebrow">FILTER &amp; SORT</span><h2>Narrow the list</h2></div>
    </div>
    <form class="filter-panel" method="GET" action="{{ route('reports.index') }}" data-auto-filter>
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
                <div class="filter-field">
                    <label class="field-label" for="statusFilter">Status</label>
                    <select class="input filter-select" id="statusFilter" name="status">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\ReportStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label class="field-label" for="caseGroupFilter">Case group</label>
                    <select class="input filter-select" id="caseGroupFilter" name="case_group">
                        <option value="">All case groups</option>
                        <option value="in_progress" @selected(($filters['case_group'] ?? '') === 'in_progress')>In-progress cases</option>
                        <option value="completed" @selected(($filters['case_group'] ?? '') === 'completed')>Completed cases</option>
                        <option value="cancelled_by_user" @selected(($filters['case_group'] ?? '') === 'cancelled_by_user')>Cancelled by me</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="field-label" for="dateFrom">From</label>
                    <input class="input filter-date" id="dateFrom" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="filter-field">
                    <label class="field-label" for="dateTo">To</label>
                    <input class="input filter-date" id="dateTo" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="filter-field">
                    <label class="field-label" for="sortFilter">Sort by</label>
                    <select class="input filter-select" id="sortFilter" name="sort">
                        <option value="">Urgent &amp; aging first</option>
                        <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest first</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
                        <option value="priority" @selected(($filters['sort'] ?? '') === 'priority')>Priority</option>
                    </select>
                </div>
            </div>
        </div>
        <noscript><button class="button button-outline" type="submit">Apply filters</button></noscript>
    </form>
    @include('partials.active-filters')
</section>

<section class="panel section-panel">
    <div class="section-heading">
        <div><span class="eyebrow">RESULTS</span><h2>Your reports</h2></div>
        <div class="results-meta">
            <p class="archive-result-count">Showing {{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }}</p>
            @include('partials.page-selector', ['paginator' => $reports, 'id' => 'resident'])
        </div>
    </div>
    @php($caseFilters = request()->except(['page', 'status', 'case_group']))
    <nav class="case-tabs" aria-label="My report case groups">
        <a class="case-tab {{ empty($filters['case_group']) ? 'active' : '' }}" href="{{ route('reports.index', $caseFilters) }}">All reports <span>{{ $caseCounts['all'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'in_progress' ? 'active' : '' }}" href="{{ route('reports.index', array_merge($caseFilters, ['case_group' => 'in_progress'])) }}">In-progress <span>{{ $caseCounts['in_progress'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'completed' ? 'active' : '' }}" href="{{ route('reports.index', array_merge($caseFilters, ['case_group' => 'completed'])) }}">Completed <span>{{ $caseCounts['completed'] }}</span></a>
        <a class="case-tab {{ ($filters['case_group'] ?? '') === 'cancelled_by_user' ? 'active' : '' }}" href="{{ route('reports.index', array_merge($caseFilters, ['case_group' => 'cancelled_by_user'])) }}">Cancelled by me <span>{{ $caseCounts['cancelled_by_user'] }}</span></a>
    </nav>
    @if ($reports->isEmpty())
        <div class="empty-state"><span class="empty-icon">▤</span><h3>No matching reports</h3><p>Try another filter or submit a new community report.</p><a class="button button-outline" href="{{ route('reports.create') }}">Submit a report</a></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Reference / report</th><th>Category</th><th>Location</th><th>Status</th><th>Filed at</th><th>Last status update</th><th></th></tr></thead>
            <tbody>
            @foreach ($reports as $report)
                @php($lastUpdate = $report->updates->first())
                <tr>
                    <td><a class="table-title" href="{{ route('reports.show', $report) }}">{{ $report->subject }}</a><small class="table-sub">{{ $report->reference_code }}</small></td>
                    <td>{{ $report->category }}</td>
                    <td>{{ $report->purok ?: $report->barangay }}<small class="table-sub">{{ $report->municipality }}</small></td>
                    <td><span class="status-pill {{ $report->status->badgeClass() }}">{{ $report->status->label() }}</span></td>
                    <td>{{ $report->created_at->format('M j, Y') }} @include('partials.age-badge')<small class="table-sub">{{ $report->created_at->format('g:i A') }}</small></td>
                    <td>{{ $lastUpdate?->created_at?->format('M j, Y') ?? 'No update' }}@if($lastUpdate)<small class="table-sub">{{ $lastUpdate->created_at->format('g:i A') }}</small>@endif</td>
                    <td><a class="icon-link" href="{{ route('reports.show', $report) }}" aria-label="View report">→</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="pagination-wrap">{{ $reports->links() }}</div>
    @endif
</section>
@endsection
