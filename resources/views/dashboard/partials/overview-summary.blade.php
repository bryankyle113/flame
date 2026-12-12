@php
    $totalFlags = $stats['overdue_inspections'] + $stats['supplies_low'] + $stats['pending_issues'];
@endphp

<div class="row g-3 align-items-stretch mb-4 dashboard-overview-row">
    <div class="col-12 col-lg-9 dashboard-overview-main">
        <section class="dashboard-alert-summary {{ $totalFlags > 0 ? 'has-attention' : 'all-clear' }}" aria-labelledby="dashboard-alert-summary-title">
            <div class="dashboard-alert-summary-header">
                <h2 id="dashboard-alert-summary-title" class="dashboard-alert-summary-title">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <span>
                        @if($totalFlags === 0)
                            No open alerts need attention
                        @elseif($totalFlags === 1)
                            1 open alert needs attention
                        @else
                            {{ $totalFlags }} open alerts need attention
                        @endif
                    </span>
                </h2>
                <a href="#dashboard-alerts" class="dashboard-alert-summary-action">
                    Jump to Alerts <i class="bi bi-arrow-down" aria-hidden="true"></i>
                </a>
            </div>

            <div class="dashboard-alert-summary-breakdown" role="group" aria-label="Open alert breakdown">
                <a href="{{ route('inspections.index', ['filter' => 'overdue']) }}" class="dashboard-alert-chip is-danger"><strong>{{ $stats['overdue_inspections'] }}</strong> {{ \Illuminate\Support\Str::plural('overdue inspection', $stats['overdue_inspections']) }}</a>
                <a href="{{ route('issue-reports.index') }}" class="dashboard-alert-chip is-info"><strong>{{ $stats['pending_issues'] }}</strong> {{ \Illuminate\Support\Str::plural('pending issue report', $stats['pending_issues']) }}</a>
                <a href="{{ route('supplies.index', ['low_stock' => 1]) }}" class="dashboard-alert-chip is-warning"><strong>{{ $stats['supplies_low'] }}</strong> {{ \Illuminate\Support\Str::plural('low-stock supply', $stats['supplies_low']) }}</a>
            </div>
        </section>

        @include('dashboard.partials.kpi-cards')
    </div>

    <div class="col-12 col-lg-3">
        <section class="flame-card dashboard-readiness-card h-100" aria-labelledby="dashboard-readiness-title">
            <h2 id="dashboard-readiness-title" class="h6 fw-semibold mb-0">Station Readiness</h2>
            <div
                class="dashboard-readiness-gauge{{ $stats['readiness_percent'] === null ? ' is-empty' : '' }}"
                role="img"
                aria-label="{{ $stats['readiness_percent'] === null ? 'No data for station readiness' : 'Station readiness '.$stats['readiness_percent'].' percent based on FLAME-recorded data' }}"
            >
                <span class="dashboard-readiness-gauge-value">
                    {{ $stats['readiness_percent'] === null ? 'No data' : $stats['readiness_percent'].'%' }}
                </span>
            </div>
            <div class="dashboard-readiness-status{{ $stats['readiness_percent'] === null ? ' is-empty' : '' }}">
                <span class="dashboard-readiness-status-dot" aria-hidden="true"></span>
                {{ $stats['readiness_percent'] === null ? 'No data' : 'Response Ready' }}
            </div>
            <div class="dashboard-readiness-footer" aria-label="Readiness category ratios">
                @foreach(['personnel', 'vehicles', 'equipment'] as $key)
                    @php($category = $stats['readiness_categories'][$key])
                    <span>
                        {{ $category['label'] }} {{ $category['available'] }}/{{ $category['total'] }}
                        @if($category['percent'] === null)
                            (No records)
                        @else
                            ({{ $category['percent'] }}%)
                        @endif
                    </span>
                    @if(! $loop->last)
                        <span aria-hidden="true">·</span>
                    @endif
                @endforeach
            </div>
            <p class="dashboard-readiness-disclaimer">Based on FLAME-recorded data only; not a readiness certification.</p>
        </section>
    </div>
</div>
