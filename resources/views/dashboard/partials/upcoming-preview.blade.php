<div class="flame-card dashboard-preview-card dashboard-upcoming-card p-3 h-100" data-dashboard-filter-panel="schedule">
    <div class="dashboard-preview-heading mb-3">
        <h2 class="h6 fw-semibold mb-1">Upcoming schedule</h2>
        <p class="small text-muted mb-0">Next 7 days, grouped by date.</p>
    </div>

    <div class="dashboard-filter-list mb-3" role="group" aria-label="Filter upcoming schedule">
        <button type="button" class="dashboard-filter is-active" data-dashboard-filter="all" aria-pressed="true">
            All Schedule
        </button>
        <button type="button" class="dashboard-filter" data-dashboard-filter="inspections" aria-pressed="false">
            Inspections
        </button>
        @if($user->isOfficer())
            <button type="button" class="dashboard-filter" data-dashboard-filter="maintenance" aria-pressed="false">
                Maintenance
            </button>
        @endif
    </div>

    @forelse($upcomingSchedule as $events)
        @php
            $date = $events->first()['scheduled_date'];
            $dateLabel = $date->isToday() ? 'Today · '.$date->format('M j') : $date->format('l, M j');
        @endphp
        <section class="dashboard-preview-group dashboard-schedule-date" data-dashboard-date-group>
            <h3 class="dashboard-date-heading">
                <span>{{ $dateLabel }}</span>
                <span class="dashboard-date-count" data-dashboard-group-count>
                    {{ $events->count() }} {{ \Illuminate\Support\Str::plural('item', $events->count()) }}
                </span>
            </h3>
            @foreach($events as $event)
                <a
                    href="{{ $event['url'] }}"
                    class="dashboard-preview-link dashboard-schedule-link d-flex align-items-center justify-content-between gap-2 py-2 border-bottom"
                    data-dashboard-filter-item="{{ $event['category'] }}"
                >
                    <span class="min-w-0">
                        <span class="d-block fw-semibold small text-truncate">{{ $event['title'] }}</span>
                        @if($event['subtitle'] !== '')
                            <span class="d-block small text-muted dashboard-preview-subtitle">{{ $event['subtitle'] }}</span>
                        @endif
                    </span>
                    <span class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span class="dashboard-schedule-type is-{{ $event['category'] === 'inspections' ? 'inspection' : 'maintenance' }}">{{ $event['type'] }}</span>
                        @if($event['status'])
                            <span class="dashboard-status is-{{ $event['status_level'] }}">{{ $event['status'] }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </section>
    @empty
        <div class="text-muted small py-3 text-center">Nothing scheduled in the next 7 days.</div>
    @endforelse

    @if($upcomingSchedule->isNotEmpty())
        <div class="dashboard-schedule-empty small text-muted py-2" data-dashboard-filter-empty hidden>
            No events match this filter in the next 7 days.
        </div>
    @endif

    <div class="d-flex flex-wrap gap-3 mt-2">
        <a href="{{ route('inspections.index') }}" class="dashboard-preview-action">View full inspection schedule</a>
        @if($user->isOfficer())
            <a href="{{ route('maintenance.index') }}" class="dashboard-preview-action">View full maintenance schedule</a>
        @endif
    </div>
</div>
