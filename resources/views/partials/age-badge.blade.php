@if ($tier = $report->ageTier())
    <span class="age-badge age-{{ $tier }}" role="img" aria-label="{{ $report->ageLabel() }}" title="{{ $report->ageLabel() }} · filed {{ $report->created_at->diffForHumans() }}">◷</span>
@endif
