@extends('layouts.app')
@section('title', 'Dashboard')
@section('pageTitle', 'Dashboard')
@section('content')
<section class="welcome-banner"><div><span class="eyebrow-light">BARANGAY TALON · AMADEO</span><h2>Good day, {{ explode(' ', auth()->user()->name)[0] }}.</h2><p>Every clear report helps the community respond faster.</p></div><a class="button button-light" href="{{ route('reports.create') }}">＋ Submit a report</a></section>
<section class="stats-grid resident-stats">
    <article class="stat-card"><span class="stat-icon blue">▤</span><span class="stat-label">Your reports</span><strong>{{ $counts['total'] }}</strong><small>All submissions</small></article>
    <article class="stat-card"><span class="stat-icon orange">＋</span><span class="stat-label">This month</span><strong>{{ $counts['this_month'] }}</strong><small>Reports you filed</small></article>
    <article class="stat-card"><span class="stat-icon blue">◷</span><span class="stat-label">In progress</span><strong>{{ $counts['in_progress'] }}</strong><small>Awaiting review or active</small></article>
    <article class="stat-card"><span class="stat-icon green">✓</span><span class="stat-label">Completed</span><strong>{{ $counts['resolved'] }}</strong><small>Resolved reports</small></article>
    <article class="stat-card"><span class="stat-icon red">×</span><span class="stat-label">Cancelled by you</span><strong>{{ $counts['cancelled_by_user'] }}</strong><small>Reports withdrawn</small></article>
</section>
<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">YOUR ACTIVITY</span><h2>Recent reports</h2></div><a class="text-link" href="{{ route('reports.index') }}">See all <span aria-hidden="true">→</span></a></div>
        @if ($reports->isEmpty())
            <div class="empty-state"><span class="empty-icon">＋</span><h3>No reports yet</h3><p>Start by telling your barangay about a community concern.</p><a class="button button-outline" href="{{ route('reports.create') }}">Create your first report</a></div>
        @else
            <div class="table-wrap"><table><thead><tr><th>Report</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach ($reports as $report)
                <tr><td><a class="table-title" href="{{ route('reports.show', $report) }}">{{ $report->subject }}</a><small class="table-sub">{{ $report->reference_code }}</small></td><td>{{ $report->created_at->format('M j, Y') }}</td><td><span class="status-pill {{ $report->status->badgeClass() }}">{{ $report->status->label() }}</span></td><td><a class="icon-link" href="{{ route('reports.show', $report) }}" aria-label="View report">→</a></td></tr>
            @endforeach
            </tbody></table></div>
        @endif
    </section>
    <aside class="side-stack">
        <section class="panel quick-panel">
            <div class="panel-heading"><div><span class="eyebrow">QUICK ACTIONS</span><h2>How can we help?</h2></div></div>
            <a class="action-row" href="{{ route('reports.create') }}"><span class="action-icon">＋</span><span><strong>Submit a complaint</strong><small>Report a local concern</small></span><b>→</b></a>
            @if (auth()->user()->isAdmin())<a class="action-row" href="{{ route('admin.index') }}"><span class="action-icon">▦</span><span><strong>Open admin console</strong><small>Review incoming reports</small></span><b>→</b></a>@endif
        </section>
        <section class="panel hotline-panel">
            <div class="panel-heading"><div><span class="eyebrow">COMMUNITY SUPPORT</span><h2>Emergency contacts</h2></div><span class="stat-icon orange">☎</span></div>
            <p class="muted">Add numbers verified by Barangay Talon before using this contact list.</p>
            <div class="contact-placeholder"><strong>Barangay Talon Hall</strong><span>Verified contact number not configured</span></div>
            <div class="contact-placeholder"><strong>Amadeo emergency response</strong><span>Verified contact number not configured</span></div>
            <div class="safety-note">BayanAlert does not dispatch emergency responders. For immediate danger, contact the appropriate verified emergency service.</div>
        </section>
    </aside>
</div>
@endsection
