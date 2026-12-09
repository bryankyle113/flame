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
                        No open alerts or pending items
                    @elseif($totalFlags === 1)
                        1 record needs attention
                    @else
                        {{ $totalFlags }} records need attention
                    @endif
                </h2>
                <p class="small officer-priority-note mb-0">
                    Counts overdue inspections, low-stock supplies, and pending issue reports recorded in FLAME; it does not certify real-world readiness.
                </p>
            </div>
            <div class="col-12 col-md-5 text-md-end officer-review-queue">
                <div class="small officer-priority-label">Pending issue reports</div>
                <div class="display-6 fw-semibold lh-1 my-2 officer-pending-count">{{ $stats['pending_issues'] }}</div>
                <a href="{{ route('issue-reports.index', ['status' => 'submitted']) }}" class="small text-decoration-none fw-semibold officer-review-link">
                    Open review queue <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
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

    {{-- Alerts & Upcoming Schedule --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="flame-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-semibold mb-0">Recent alerts</h2>
                    <span class="small text-muted officer-section-count">{{ $alerts->count() }} active</span>
                </div>

                @forelse($alerts as $alert)
                    <a href="{{ $alert['url'] }}" class="officer-list-row d-flex align-items-start gap-3 text-decoration-none text-dark py-2 border-bottom">
                        @php
                            $bg = match($alert['level']) {
                                'danger' => 'bg-danger-subtle text-danger',
                                'warning' => 'bg-warning-subtle text-warning-emphasis',
                                default => 'bg-primary-subtle text-primary',
                            };
                        @endphp
                        <span class="officer-alert-icon rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $bg }}" aria-hidden="true">
                            <i class="bi {{ $alert['icon'] }}"></i>
                        </span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold small text-truncate">{{ $alert['title'] }}</div>
                            <div class="text-muted officer-list-note">{{ $alert['subtitle'] }}</div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small mt-1" aria-hidden="true"></i>
                    </a>
                @empty
                    <div class="text-muted small py-3 text-center">
                        No overdue inspections, low-stock items, or pending issue reports right now.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="flame-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-semibold mb-0">Upcoming - next 7 days</h2>
                    <a href="{{ route('inspections.index') }}" class="small text-decoration-none fw-semibold officer-action-link">View all</a>
                </div>

                @forelse($upcomingInspections as $insp)
                    <a href="{{ route('inspections.show', $insp) }}" class="officer-list-row d-flex align-items-center gap-3 text-decoration-none text-dark py-2 border-bottom">
                        <div class="officer-date-marker bg-light border rounded-3 text-center px-2 py-1 flex-shrink-0">
                            <div class="text-muted officer-date-month">{{ $insp->scheduled_date->format('M') }}</div>
                            <div class="fw-semibold lh-1 officer-date-number">{{ $insp->scheduled_date->format('j') }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-truncate">Inspection: {{ $insp->assetLabel() }}</div>
                            <div class="text-muted officer-list-note">Scheduled inspection</div>
                        </div>
                    </a>
                @empty
                @endforelse

                @forelse($upcomingMaintenance as $maint)
                    <a href="{{ route('maintenance.show', $maint) }}" class="officer-list-row d-flex align-items-center gap-3 text-decoration-none text-dark py-2 border-bottom">
                        <div class="officer-date-marker bg-light border rounded-3 text-center px-2 py-1 flex-shrink-0">
                            <div class="text-muted officer-date-month">{{ $maint->scheduled_date->format('M') }}</div>
                            <div class="fw-semibold lh-1 officer-date-number">{{ $maint->scheduled_date->format('j') }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-truncate">Maintenance: {{ $maint->assetLabel() }}</div>
                            <div class="text-muted officer-list-note">{{ ucfirst($maint->maintenance_type) }} &bull; {{ ucfirst(str_replace('_', ' ', $maint->status)) }}</div>
                        </div>
                    </a>
                @empty
                @endforelse

                @if($upcomingInspections->isEmpty() && $upcomingMaintenance->isEmpty())
                    <div class="text-muted small py-3 text-center">No inspections or maintenance scheduled in the next 7 days.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Quick Access --}}
    <h2 class="h6 fw-bold mb-3">Quick Access</h2>
    <div class="row g-3">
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
</div>
@endsection
