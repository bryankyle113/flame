@extends('layouts.app')

@section('title', 'Station Dashboard')

@section('content')
<div class="mb-3">
    <div class="text-danger fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">Station Command Center</div>
    <h1 class="h3 fw-bold mb-1">Station dashboard</h1>
    <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
</div>

{{-- Red Hero Banner --}}
<div class="flame-hero-banner p-4 mb-4 shadow-sm">
    <div class="row align-items-center g-3">
        <div class="col-12 col-md-7">
            <div class="small opacity-75 mb-1">
                <i class="bi bi-circle-fill text-success me-1" style="font-size: 0.55rem;"></i>
                Records Summary
            </div>
            <h2 class="h4 fw-bold mb-1">
                @php
                    $totalFlags = $stats['overdue_inspections'] + $stats['supplies_low'] + $stats['pending_issues'];
                @endphp
                @if($totalFlags === 0)
                    All Logged Records Nominal
                @else
                    {{ $totalFlags }} Active Alert(s) &amp; Pending Item(s)
                @endif
            </h2>
            <p class="small opacity-75 mb-0">
                Summaries reflect records entered into FLAME and do not independently certify real-world operational readiness.
            </p>
        </div>
        <div class="col-12 col-md-5 text-md-end">
            <div class="small opacity-75">Pending Issue Reports</div>
            <div class="display-6 fw-bold">{{ $stats['pending_issues'] }}</div>
            <a href="{{ route('issue-reports.index', ['status' => 'submitted']) }}" class="text-white small text-decoration-none fw-semibold">
                Open Review Queue <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>

{{-- 4 KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon"><i class="bi bi-box-seam"></i></span>
                <a href="{{ route('equipment.index') }}" class="flame-arrow-btn" aria-label="View equipment"><i class="bi bi-arrow-right"></i></a>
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
                <span class="flame-kpi-icon"><i class="bi bi-people"></i></span>
                <a href="{{ route('personnel.index') }}" class="flame-arrow-btn" aria-label="View personnel"><i class="bi bi-arrow-right"></i></a>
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
                <span class="flame-kpi-icon"><i class="bi bi-truck"></i></span>
                <a href="{{ route('vehicles.index') }}" class="flame-arrow-btn" aria-label="View vehicles"><i class="bi bi-arrow-right"></i></a>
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
                <span class="flame-kpi-icon"><i class="bi bi-layers"></i></span>
                <a href="{{ route('supplies.index') }}" class="flame-arrow-btn" aria-label="View resources"><i class="bi bi-arrow-right"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['supplies_total'] }}</div>
                <div class="fw-semibold small">Resources</div>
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
                <h2 class="h6 fw-bold mb-0">Recent Alerts</h2>
                <span class="badge bg-danger-subtle text-danger">{{ $alerts->count() }} active</span>
            </div>

            @forelse($alerts as $alert)
                <a href="{{ $alert['url'] }}" class="d-flex align-items-start gap-3 text-decoration-none text-dark py-2 border-bottom">
                    @php
                        $bg = match($alert['level']) {
                            'danger' => 'bg-danger-subtle text-danger',
                            'warning' => 'bg-warning-subtle text-warning-emphasis',
                            default => 'bg-primary-subtle text-primary',
                        };
                    @endphp
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $bg }}" style="width: 36px; height: 36px;">
                        <i class="bi {{ $alert['icon'] }}"></i>
                    </span>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small text-truncate">{{ $alert['title'] }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">{{ $alert['subtitle'] }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-muted small mt-1"></i>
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
                <h2 class="h6 fw-bold mb-0">Upcoming (Next 7 Days)</h2>
                <a href="{{ route('inspections.index') }}" class="small text-danger text-decoration-none fw-semibold">View All</a>
            </div>

            @forelse($upcomingInspections as $insp)
                <a href="{{ route('inspections.show', $insp) }}" class="d-flex align-items-center gap-3 text-decoration-none text-dark py-2 border-bottom">
                    <div class="bg-light border rounded-3 text-center px-2 py-1 flex-shrink-0" style="min-width: 48px;">
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem;">{{ $insp->scheduled_date->format('M') }}</div>
                        <div class="fw-bold lh-1">{{ $insp->scheduled_date->format('d') }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">Inspection: {{ $insp->assetLabel() }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Scheduled inspection</div>
                    </div>
                </a>
            @empty
            @endforelse

            @forelse($upcomingMaintenance as $maint)
                <a href="{{ route('maintenance.show', $maint) }}" class="d-flex align-items-center gap-3 text-decoration-none text-dark py-2 border-bottom">
                    <div class="bg-light border rounded-3 text-center px-2 py-1 flex-shrink-0" style="min-width: 48px;">
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem;">{{ $maint->scheduled_date->format('M') }}</div>
                        <div class="fw-bold lh-1">{{ $maint->scheduled_date->format('d') }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">Maintenance: {{ $maint->assetLabel() }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ ucfirst($maint->maintenance_type) }} &bull; {{ ucfirst(str_replace('_', ' ', $maint->status)) }}</div>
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
                <span class="flame-kpi-icon"><i class="bi bi-exclamation-triangle"></i></span>
                <span class="fw-semibold small">Report Issue</span>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('inspections.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-clipboard-check"></i></span>
                <span class="fw-semibold small">Schedule Inspection</span>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('maintenance.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-wrench-adjustable"></i></span>
                <span class="fw-semibold small">New Maintenance</span>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('supplies.transactions') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-clock-history"></i></span>
                <span class="fw-semibold small">Supply Stock Ledger</span>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
        </a>
    </div>
</div>
@endsection
