@if ($paginator->lastPage() > 1)
    <form class="page-selector" method="GET" action="{{ request()->url() }}" data-auto-filter>
        @foreach (request()->except('page') as $key => $value)
            @if (is_scalar($value) && $value !== '')
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <label class="field-label" for="pageSelect-{{ $id ?? 'default' }}">Page</label>
        <select class="input filter-select" id="pageSelect-{{ $id ?? 'default' }}" name="page">
            @for ($page = 1; $page <= $paginator->lastPage(); $page++)
                <option value="{{ $page }}" @selected($paginator->currentPage() === $page)>{{ $page }} of {{ $paginator->lastPage() }}</option>
            @endfor
        </select>
        <noscript><button class="button button-small button-outline" type="submit">Go</button></noscript>
    </form>
@endif
