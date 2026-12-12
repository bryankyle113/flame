@php
    $totalFlags = $stats['overdue_inspections'] + $stats['supplies_low'] + $stats['pending_issues'];
@endphp

<div class="row g-3 align-items-stretch mb-4 dashboard-overview-row">
    <div class="col-12 col-lg-7">
        <section class="dashboard-alert-summary {{ $totalFlags > 0 ? 'has-attention' : 'all-clear' }}" aria-labelledby="dashboard-alert-summary-title">
            <div class="dashboard-alert-summary-copy">
                <div class="small dashboard-alert-summary-label">
                    <span class="dashboard-alert-dot {{ $totalFlags > 0 ? 'is-urgent' : 'is-clear' }}" aria-hidden="true"></span>
                    Alert summary
                </div>
                <h2 id="dashboard-alert-summary-title" class="h6 fw-semibold mb-0">
                    @if($totalFlags === 0)
                        No open alerts need attention
                    @elseif($totalFlags === 1)
                        1 open alert needs attention
                    @else
                        {{ $totalFlags }} open alerts need attention
                    @endif
                </h2>
            </div>

            <div class="dashboard-alert-summary-breakdown" role="group" aria-label="Open alert breakdown">
                <a href="{{ route('inspections.index', ['filter' => 'overdue']) }}" class="dashboard-alert-chip is-danger"><strong>{{ $stats['overdue_inspections'] }}</strong> {{ \Illuminate\Support\Str::plural('overdue inspection', $stats['overdue_inspections']) }}</a>
                <a href="{{ route('supplies.index', ['low_stock' => 1]) }}" class="dashboard-alert-chip is-warning"><strong>{{ $stats['supplies_low'] }}</strong> {{ \Illuminate\Support\Str::plural('low-stock supply', $stats['supplies_low']) }}</a>
                <a href="{{ route('issue-reports.index') }}" class="dashboard-alert-chip is-info"><strong>{{ $stats['pending_issues'] }}</strong> {{ \Illuminate\Support\Str::plural('pending issue report', $stats['pending_issues']) }}</a>
            </div>

            <a href="#dashboard-alerts" class="dashboard-alert-summary-action">
                Jump to alerts <i class="bi bi-arrow-down-right" aria-hidden="true"></i>
            </a>
        </section>
    </div>

    <div class="col-12 col-lg-5">
        <section class="flame-card dashboard-readiness-card p-3 h-100" aria-labelledby="dashboard-readiness-title">
            <div class="dashboard-readiness-header">
                <div>
                    <div class="small text-muted mb-1">Station readiness</div>
                    <h2 id="dashboard-readiness-title" class="h6 fw-semibold mb-0">FLAME-recorded data</h2>
                </div>
                <div
                    class="dashboard-readiness-gauge{{ $stats['readiness_percent'] === null ? ' is-empty' : '' }}"
                    style="--readiness-percent: {{ $stats['readiness_percent'] ?? 0 }}"
                    role="img"
                    aria-label="{{ $stats['readiness_percent'] === null ? 'No data for station readiness' : 'Station readiness '.$stats['readiness_percent'].' percent based on FLAME-recorded data' }}"
                >
                    <span class="dashboard-readiness-gauge-value">
                        {{ $stats['readiness_percent'] === null ? 'No data' : $stats['readiness_percent'].'%' }}
                    </span>
                </div>
            </div>
            <div class="dashboard-readiness-categories">
                @foreach($stats['readiness_categories'] as $category)
                    <div class="dashboard-readiness-category">
                        <span>{{ $category['label'] }}</span>
                        <strong>
                            {{ $category['available'] }} / {{ $category['total'] }}
                            @if($category['percent'] !== null)
                                <span class="text-muted">({{ $category['percent'] }}%)</span>
                            @else
                                <span class="text-muted">(No records)</span>
                            @endif
                        </strong>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mb-0 mt-2">Based on FLAME-recorded data only; not a readiness certification.</p>
        </section>
    </div>
</div>
