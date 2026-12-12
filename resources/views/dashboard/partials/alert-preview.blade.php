@php
    $alertCount = $alertGroups->sum('count');
@endphp

<div id="dashboard-alerts" class="flame-card dashboard-preview-card dashboard-recent-alerts-card p-3 h-100" tabindex="-1" data-dashboard-filter-panel="alerts">
    <div class="dashboard-preview-heading mb-3">
        <h2 class="h6 fw-semibold mb-1">Recent alerts</h2>
        <p class="small text-muted mb-0">Inspections, issue reports and stock needing attention.</p>
    </div>

    <div class="dashboard-filter-list mb-3" role="group" aria-label="Filter recent alerts">
        <button type="button" class="dashboard-filter is-active" data-dashboard-filter="all" aria-pressed="true">
            <span>All</span>
            <span class="dashboard-filter-count">{{ $alertCount }}</span>
        </button>
        @foreach($alertGroups as $group)
            <button type="button" class="dashboard-filter" data-dashboard-filter="{{ $group['key'] }}" aria-pressed="false">
                <span>{{ $group['key'] === 'overdue' ? 'Overdue' : ($group['key'] === 'issues' ? 'Issues' : $group['tab_label']) }}</span>
                <span class="dashboard-filter-count">{{ $group['count'] }}</span>
            </button>
        @endforeach
    </div>

    @foreach($alertGroups as $group)
        <section class="dashboard-preview-group" data-dashboard-filter-item="{{ $group['key'] }}">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <h3 class="small fw-semibold mb-0">{{ $group['title'] }}</h3>
                <span class="small text-muted dashboard-preview-count">{{ $group['count'] }}</span>
            </div>

            @forelse($group['items'] as $alert)
                <a href="{{ $alert['url'] }}" class="dashboard-preview-link dashboard-alert-link d-flex align-items-center justify-content-between gap-2 py-2 border-bottom">
                    <span class="min-w-0">
                        <span class="d-block fw-semibold small text-truncate">
                            {{ $alert['title'] }}
                            @if($group['key'] === 'overdue' && $alert['subtitle'] !== '')
                                <span class="fw-normal text-muted"> &middot; {{ $alert['subtitle'] }}</span>
                            @endif
                        </span>
                        @if($alert['subtitle'] !== '' && $group['key'] !== 'overdue')
                            <span class="d-block small text-muted dashboard-preview-subtitle">{{ $alert['subtitle'] }}</span>
                        @endif
                    </span>
                    <span class="dashboard-status is-{{ $alert['status_level'] }} flex-shrink-0">{{ $alert['status'] }}</span>
                </a>
            @empty
                <div class="small text-muted py-2">No {{ \Illuminate\Support\Str::lower($group['title']) }} right now.</div>
            @endforelse

            <a href="{{ $group['view_url'] }}" class="dashboard-preview-action">
                {{ $group['view_label'] }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </section>
    @endforeach
</div>
