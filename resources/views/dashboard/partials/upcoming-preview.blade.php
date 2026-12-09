<div class="flame-card dashboard-preview-card p-3 h-100">
    <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
        <div>
            <h2 class="h6 fw-semibold mb-1">Upcoming schedule</h2>
            <p class="small text-muted mb-0">Next 7 days, grouped by date.</p>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="{{ route('inspections.index') }}" class="dashboard-preview-action dashboard-preview-header-action">Inspections</a>
            @if($user->isOfficer())
                <a href="{{ route('maintenance.index') }}" class="dashboard-preview-action dashboard-preview-header-action">Maintenance</a>
            @endif
        </div>
    </div>

    @forelse($upcomingSchedule as $events)
        <section class="dashboard-preview-group">
            <h3 class="dashboard-date-heading">{{ $events->first()['scheduled_date']->format('l, M j') }}</h3>
            @foreach($events as $event)
                <a href="{{ $event['url'] }}" class="dashboard-preview-link dashboard-schedule-link d-flex align-items-start gap-2 py-2 border-bottom">
                    <span class="dashboard-schedule-type">{{ $event['type'] }}</span>
                    <span class="min-w-0">
                        <span class="d-block fw-semibold small text-truncate">{{ $event['title'] }}</span>
                        <span class="d-block small text-muted dashboard-preview-subtitle">{{ $event['subtitle'] }}</span>
                    </span>
                </a>
            @endforeach
        </section>
    @empty
        <div class="text-muted small py-3 text-center">Nothing scheduled in the next 7 days.</div>
    @endforelse
</div>
