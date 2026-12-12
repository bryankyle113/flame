@extends('layouts.app')

@section('title', 'Station Dashboard')

@section('content')
<div class="officer-dashboard">
    @php
        $totalFlags = $stats['overdue_inspections'] + $stats['supplies_low'] + $stats['pending_issues'];
    @endphp

    <div class="officer-dashboard-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="text-muted small mb-1">Station overview</div>
            <h1 class="h3 fw-semibold mb-1">Station dashboard</h1>
            <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
        </div>
        <nav class="officer-dashboard-actions d-flex flex-wrap gap-2" aria-label="Quick actions">
            <a href="{{ route('issue-reports.create') }}" class="officer-dashboard-action">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Report Issue
            </a>
            <a href="{{ route('inspections.create') }}" class="officer-dashboard-action">
                <i class="bi bi-clipboard-check" aria-hidden="true"></i>Schedule Inspection
            </a>
            <a href="{{ route('maintenance.create') }}" class="officer-dashboard-action">
                <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>New Maintenance
            </a>
            <a href="{{ route('supplies.transactions') }}" class="officer-dashboard-action">
                <i class="bi bi-clock-history" aria-hidden="true"></i>Stock Ledger
            </a>
        </nav>
    </div>

    <div class="row g-3 align-items-stretch mb-4">
        <div class="col-12 col-lg-7">
            <section class="flame-hero-banner officer-priority-card {{ $totalFlags > 0 ? 'has-attention' : 'all-clear' }} p-4 h-100" aria-labelledby="officer-alert-summary-title">
                <div class="small officer-priority-label mb-2">
                    <span class="officer-status-dot {{ $totalFlags > 0 ? 'is-urgent' : 'is-clear' }}" aria-hidden="true"></span>
                    Alert summary
                </div>
                <h2 id="officer-alert-summary-title" class="h4 fw-semibold mb-3 officer-priority-title">
                    @if($totalFlags === 0)
                        No open alerts need attention
                    @elseif($totalFlags === 1)
                        1 open alert needs attention
                    @else
                        {{ $totalFlags }} open alerts need attention
                    @endif
                </h2>
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Open alert breakdown">
                    <a href="{{ route('inspections.index', ['filter' => 'overdue']) }}" class="officer-status-chip is-danger">
                        {{ $stats['overdue_inspections'] }} {{ \Illuminate\Support\Str::plural('overdue inspection', $stats['overdue_inspections']) }}
                    </a>
                    <a href="{{ route('supplies.index', ['low_stock' => 1]) }}" class="officer-status-chip is-warning">
                        {{ $stats['supplies_low'] }} {{ \Illuminate\Support\Str::plural('low-stock supply', $stats['supplies_low']) }}
                    </a>
                    <a href="{{ route('issue-reports.index') }}" class="officer-status-chip is-info">
                        {{ $stats['pending_issues'] }} {{ \Illuminate\Support\Str::plural('pending issue report', $stats['pending_issues']) }}
                    </a>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-5">
            <section class="flame-card officer-readiness-card p-4 h-100" aria-labelledby="officer-readiness-title">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="small text-muted mb-1">Station readiness</div>
                        <h2 id="officer-readiness-title" class="h6 fw-semibold mb-0">FLAME-recorded data</h2>
                    </div>
                    <div
                        class="officer-readiness-gauge{{ $stats['readiness_percent'] === null ? ' is-empty' : '' }}"
                        style="--readiness-percent: {{ $stats['readiness_percent'] ?? 0 }}"
                        role="img"
                        aria-label="{{ $stats['readiness_percent'] === null ? 'No data for station readiness' : 'Station readiness '.$stats['readiness_percent'].' percent based on FLAME-recorded data' }}"
                    >
                        <span class="officer-readiness-gauge-value">
                            {{ $stats['readiness_percent'] === null ? 'No data' : $stats['readiness_percent'].'%' }}
                        </span>
                    </div>
                </div>
                <div class="officer-readiness-categories mt-3">
                    @foreach($stats['readiness_categories'] as $category)
                        <div class="officer-readiness-category">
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
                <p class="small text-muted mb-0 mt-3">Based on FLAME-recorded data only; not a readiness certification.</p>
            </section>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="flame-card officer-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
                    <a href="{{ route('equipment.index') }}" class="flame-arrow-btn officer-kpi-arrow-legacy" aria-label="View equipment"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div>
                    <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['equipment_total'] }}</div>
                    <div class="fw-semibold small">Equipment</div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Good {{ $stats['equipment_good'] }} &bull; Attention {{ $stats['equipment_attention'] }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="flame-card officer-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-people"></i></span>
                    <a href="{{ route('personnel.index') }}" class="flame-arrow-btn officer-kpi-arrow-legacy" aria-label="View personnel"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div>
                    <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['personnel_total'] }}</div>
                    <div class="fw-semibold small">Personnel</div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Available / On duty: {{ $stats['personnel_available'] }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="flame-card officer-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-truck"></i></span>
                    <a href="{{ route('vehicles.index') }}" class="flame-arrow-btn officer-kpi-arrow-legacy" aria-label="View vehicles"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div>
                    <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['vehicles_total'] }}</div>
                    <div class="fw-semibold small">Vehicles</div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Available: {{ $stats['vehicles_available'] }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="flame-card officer-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-layers"></i></span>
                    <a href="{{ route('supplies.index') }}" class="flame-arrow-btn officer-kpi-arrow-legacy" aria-label="View supplies"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div>
                    <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['supplies_total'] }}</div>
                    <div class="fw-semibold small">Supplies</div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Low stock: {{ $stats['supplies_low'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent alerts and grouped schedule --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            @include('dashboard.partials.alert-preview')
        </div>

        <div class="col-12 col-lg-5">
            @include('dashboard.partials.upcoming-preview')
        </div>
    </div>
</div>
@endsection
