@php
    $chipLabels = [
        'search' => fn ($v) => 'Search: “'.$v.'”',
        'status' => fn ($v) => \App\Enums\ReportStatus::tryFrom($v)?->label() ?? $v,
        'case_group' => fn ($v) => match ($v) {
            'in_progress' => 'In-progress cases',
            'completed' => 'Completed cases',
            'cancelled_by_user' => 'Cancelled by resident',
            default => $v,
        },
        'date_from' => fn ($v) => 'From '.$v,
        'date_to' => fn ($v) => 'To '.$v,
        'sort' => fn ($v) => 'Sort: '.$v,
        'per_page' => fn ($v) => $v.' per page',
        'trashed' => fn () => 'Deleted archive',
    ];
    $activeKeys = collect(array_keys($chipLabels))->filter(fn ($key) => request()->filled($key));
@endphp
@if ($activeKeys->isNotEmpty())
    <div class="active-filters">
        <span class="active-filters-label">Active filters</span>
        @foreach ($activeKeys as $key)
            <a class="filter-chip" href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}">
                {{ $chipLabels[$key](request($key)) }} <span aria-hidden="true">×</span>
            </a>
        @endforeach
        <a class="text-link" href="{{ request()->url() }}">Clear all</a>
    </div>
@endif
