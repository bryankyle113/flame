@extends('layouts.app')

@section('title', 'Search')

@section('content')
<div class="mb-3">
    <h1 class="h3 fw-bold mb-1">Search FLAME</h1>
    <p class="text-muted small mb-0">Search equipment, vehicles, supplies, personnel, inspections, maintenance, and issue reports.</p>
</div>

@if(! $hasSearched)
    <div class="flame-card p-4 text-center text-muted">
        <i class="bi bi-search fs-3 d-block mb-2" aria-hidden="true"></i>
        Enter a name, asset code, badge number, or keyword in the search bar above.
    </div>
@else
    <p class="text-muted small mb-3">
        Results for <span class="fw-semibold text-dark">“{{ $search }}”</span>
        <span class="ms-1">Search is limited to records you can access.</span>
    </p>

    @php($hasResults = collect($groups)->contains(fn ($group) => $group['items']->isNotEmpty()))

    @if(! $hasResults)
        <div class="flame-card p-4 text-center text-muted" role="status">
            No matching records found. Try a different name, code, or keyword.
        </div>
    @else
        <div class="row g-3" aria-label="Search results by record type">
            @foreach($groups as $index => $group)
                @if($group['items']->isNotEmpty())
                    <section class="col-12 col-xl-6" aria-labelledby="search-group-{{ $index }}">
                        <div class="flame-card h-100 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 border-bottom">
                                <h2 id="search-group-{{ $index }}" class="h6 fw-semibold mb-0">
                                    <i class="bi {{ $group['icon'] }} text-danger me-1" aria-hidden="true"></i>{{ $group['label'] }}
                                </h2>
                                <span class="badge bg-light text-secondary">{{ $group['items']->count() }}</span>
                            </div>
                            <ul class="list-group list-group-flush">
                                @foreach($group['items'] as $item)
                                    <li class="list-group-item px-3 py-2">
                                        <a href="{{ $item['url'] }}" class="d-flex align-items-start justify-content-between gap-3 text-decoration-none text-reset">
                                            <span class="min-w-0">
                                                <span class="d-block fw-semibold text-break">{{ $item['title'] }}</span>
                                                @if($item['detail'] !== '')
                                                    <span class="d-block small text-muted text-break">{{ $item['detail'] }}</span>
                                                @endif
                                            </span>
                                            @if($item['status'])
                                                <span class="badge bg-secondary-subtle text-secondary flex-shrink-0 search-result-status">{{ $item['status'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
        <p class="text-muted small mt-3 mb-0">Up to {{ $resultLimit }} results per record type are shown.</p>
    @endif
@endif
@endsection
