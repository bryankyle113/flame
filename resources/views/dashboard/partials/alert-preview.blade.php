<div class="flame-card dashboard-preview-card p-3 h-100">
    <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
        <div>
            <h2 class="h6 fw-semibold mb-1">Recent alerts</h2>
            <p class="small text-muted mb-0">Highest priority first; each row opens its record.</p>
        </div>
    </div>

    @forelse($alertGroups as $group)
        @php
            $groupColor = match($group['level']) {
                'danger' => 'bg-danger-subtle text-danger',
                'warning' => 'bg-warning-subtle text-warning-emphasis',
                default => 'bg-primary-subtle text-primary',
            };
        @endphp
        <section class="dashboard-preview-group">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="dashboard-preview-icon rounded-2 d-inline-flex align-items-center justify-content-center {{ $groupColor }}" aria-hidden="true">
                    <i class="bi {{ $group['icon'] }}"></i>
                </span>
                <h3 class="small fw-semibold mb-0 flex-grow-1">{{ $group['title'] }}</h3>
                <span class="badge rounded-pill bg-light text-dark dashboard-preview-count">{{ $group['count'] }}</span>
            </div>

            @foreach($group['items'] as $alert)
                <a href="{{ $alert['url'] }}" class="dashboard-preview-link d-block py-2 border-bottom">
                    <span class="d-block fw-semibold small text-truncate">{{ $alert['title'] }}</span>
                    <span class="d-block small text-muted dashboard-preview-subtitle">{{ $alert['subtitle'] }}</span>
                </a>
            @endforeach

            @if($group['count'] > count($group['items']))
                <a href="{{ $group['view_url'] }}" class="dashboard-preview-action">
                    View all {{ $group['count'] }} records <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            @endif
        </section>
    @empty
        <div class="text-muted small py-3 text-center">
            No overdue inspections, low-stock supplies, or pending issue reports right now.
        </div>
    @endforelse
</div>
