@extends('layouts.app')

@section('title', 'Personnel Dashboard')

@section('content')
<div class="mb-3">
    <div class="text-danger fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">Brigade Member Portal</div>
    <h1 class="h3 fw-bold mb-1">Welcome, {{ $user->displayName() }}</h1>
    <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
</div>

<div class="flame-hero-banner p-4 mb-4 shadow-sm">
    <div class="row align-items-center g-3">
        <div class="col-12 col-md-7">
            <div class="small opacity-75 mb-1">
                <i class="bi bi-circle-fill text-success me-1" style="font-size: 0.55rem;"></i>
                Operational notice
            </div>
            <h2 class="h5 fw-bold mb-1">Urgent safety issues must still be reported verbally</h2>
            <p class="small opacity-75 mb-0">
                FLAME reporting does not replace immediate verbal or established emergency communication for urgent safety concerns.
            </p>
        </div>
        <div class="col-12 col-md-5 text-md-end">
            <div class="small opacity-75">FLAME-recorded station readiness</div>
            <div class="display-6 fw-bold mb-1">
                {{ $stats['readiness_percent'] === null ? 'No data' : $stats['readiness_percent'].'%' }}
            </div>
            @if($stats['readiness_percent'] !== null)
                <div class="progress bg-white bg-opacity-25 mb-2 ms-md-auto" style="height: 6px; max-width: 220px;">
                    <div class="progress-bar bg-white" role="progressbar" style="width: {{ $stats['readiness_percent'] }}%;" aria-valuenow="{{ $stats['readiness_percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            @endif
            <div class="small opacity-75 mb-2">
                @foreach($stats['readiness_categories'] as $category)
                    {{ $category['label'] }} {{ $category['available'] }}/{{ $category['total'] }}{{ $category['percent'] === null ? '' : ' ('.$category['percent'].'%)' }}@if(! $loop->last) &bull; @endif
                @endforeach
            </div>
            <div class="small opacity-75 mb-2">Based on FLAME-recorded data only; not a readiness certification.</div>
            <a href="{{ route('issue-reports.create') }}" class="btn btn-sm btn-light text-danger fw-semibold">
                <i class="bi bi-exclamation-triangle me-1"></i>Report an Issue
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon"><i class="bi bi-box-seam"></i></span>
                <a href="{{ route('equipment.index') }}" class="flame-arrow-btn" aria-label="View equipment"><i class="bi bi-arrow-right"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['equipment_total'] }}</div>
                <div class="fw-semibold small">Equipment</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon"><i class="bi bi-people"></i></span>
                <a href="{{ route('personnel.index') }}" class="flame-arrow-btn" aria-label="View personnel"><i class="bi bi-arrow-right"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['personnel_total'] }}</div>
                <div class="fw-semibold small">Personnel</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon"><i class="bi bi-truck"></i></span>
                <a href="{{ route('vehicles.index') }}" class="flame-arrow-btn" aria-label="View vehicles"><i class="bi bi-arrow-right"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['vehicles_total'] }}</div>
                <div class="fw-semibold small">Vehicles</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon"><i class="bi bi-layers"></i></span>
                <a href="{{ route('supplies.index') }}" class="flame-arrow-btn" aria-label="View supplies"><i class="bi bi-arrow-right"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['supplies_total'] }}</div>
                <div class="fw-semibold small">Supplies</div>
            </div>
        </div>
    </div>
</div>

<h2 class="h6 fw-bold mb-3">Quick Access</h2>
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('issue-reports.create') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
                <span class="fw-semibold small">Report Issue</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('equipment.index') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                <span class="fw-semibold small">View Equipment</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('vehicles.index') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-truck" aria-hidden="true"></i></span>
                <span class="fw-semibold small">View Vehicles</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('inspections.index') }}" class="flame-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
                <span class="fw-semibold small">Inspections</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        @include('dashboard.partials.alert-preview')
    </div>
    <div class="col-12 col-lg-5">
        @include('dashboard.partials.upcoming-preview')
    </div>
</div>

<div class="flame-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">My Recent Issue Submissions</h2>
        <a href="{{ route('issue-reports.index') }}" class="small text-danger text-decoration-none fw-semibold">View All</a>
    </div>
    @forelse($myReports as $report)
        <a href="{{ route('issue-reports.show', $report) }}" class="d-flex justify-content-between align-items-center gap-2 text-decoration-none text-dark py-2 border-bottom">
            <div class="min-w-0">
                <div class="fw-semibold small text-break">{{ $report->title }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">{{ $report->assetLabel() }}</div>
            </div>
            <span class="badge bg-secondary-subtle text-secondary flex-shrink-0">{{ \App\Models\IssueReport::STATUSES[$report->report_status] ?? $report->report_status }}</span>
        </a>
    @empty
        <div class="text-muted small py-2">You haven't submitted any issue reports yet.</div>
    @endforelse
</div>

@endsection
