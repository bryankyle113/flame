@extends('layouts.app')

@section('title', 'Station Dashboard')

@section('content')
<div class="officer-dashboard">
    @php
        $totalFlags = $stats['overdue_inspections'] + $stats['supplies_low'] + $stats['pending_issues'];
    @endphp

    <div class="mb-4">
        <div class="text-muted small mb-1">Station overview</div>
        <h1 class="h3 fw-semibold mb-1">Station dashboard</h1>
        <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
    </div>

    {{-- Station readiness summary --}}
    <div class="flame-hero-banner officer-priority-card {{ $totalFlags > 0 ? 'has-attention' : 'all-clear' }} p-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-md-7">
                <div class="small officer-priority-label mb-2">
                    <span class="officer-status-dot {{ $totalFlags > 0 ? 'is-urgent' : 'is-clear' }}" aria-hidden="true"></span>
                    Record status
                </div>
                <h2 class="h4 fw-semibold mb-2 officer-priority-title">
                    @if($totalFlags === 0)
                        No tracked records need attention
                    @elseif($totalFlags === 1)
                        1 record needs attention
                    @else
                        {{ $totalFlags }} records need attention
                    @endif
                </h2>
                <p class="small officer-priority-note mb-0">
                    {{ $stats['overdue_inspections'] }} {{ \Illuminate\Support\Str::plural('overdue inspection', $stats['overdue_inspections']) }} ·
                    {{ $stats['supplies_low'] }} {{ \Illuminate\Support\Str::plural('low-stock supply', $stats['supplies_low']) }} ·
                    {{ $stats['pending_issues'] }} {{ \Illuminate\Support\Str::plural('pending issue report', $stats['pending_issues']) }}. Based on FLAME records only.
                </p>
            </div>
            <div class="col-12 col-md-5 text-md-end officer-review-queue">
                <div class="small officer-priority-label">Pending issue reports</div>
                <div class="display-6 fw-semibold lh-1 my-2 officer-pending-count">{{ $stats['pending_issues'] }}</div>
                <a href="{{ route('issue-reports.index') }}" class="small text-decoration-none fw-semibold officer-review-link">
                    Review issue reports <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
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

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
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

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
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

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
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

    {{-- Quick Access --}}
    <h2 class="h6 fw-bold mb-3">Quick Access</h2>
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('issue-reports.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
                <div class="d-flex align-items-center gap-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
                    <span class="fw-semibold small">Report Issue</span>
                </div>
                <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('inspections.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
                <div class="d-flex align-items-center gap-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-clipboard-check"></i></span>
                    <span class="fw-semibold small">Schedule Inspection</span>
                </div>
                <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('maintenance.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
                <div class="d-flex align-items-center gap-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-wrench-adjustable"></i></span>
                    <span class="fw-semibold small">New Maintenance</span>
                </div>
                <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('supplies.transactions') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
                <div class="d-flex align-items-center gap-3">
                    <span class="flame-kpi-icon officer-card-icon-legacy" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                    <span class="fw-semibold small">Supply Stock Ledger</span>
                </div>
                <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    {{-- Prioritized alerts and grouped schedule --}}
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
