@extends('layouts.app')

@section('title', 'Personnel Dashboard')

@section('content')
<div class="mb-3 dashboard-personnel-header">
    <div class="text-danger fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">Brigade Member Portal</div>
    <h1 class="h3 fw-bold mb-1">Welcome, {{ $user->displayName() }}</h1>
    <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
</div>

<aside class="dashboard-operational-notice mb-4" aria-label="Operational notice">
    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
    <div>
        <div class="fw-semibold small">Urgent safety issues must still be reported verbally</div>
        <p class="small mb-0">FLAME reporting does not replace immediate verbal or established emergency communication for urgent safety concerns.</p>
    </div>
    <a href="{{ route('issue-reports.create') }}" class="dashboard-operational-action">
        Report an issue <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </a>
</aside>

@include('dashboard.partials.overview-summary')

<h2 class="h6 fw-bold mb-3">Quick Access</h2>
<div class="row g-3 mb-4 dashboard-quick-access-grid">
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('issue-reports.create') }}" class="flame-card dashboard-quick-access-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
                <span class="fw-semibold small">Report Issue</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('equipment.index') }}" class="flame-card dashboard-quick-access-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                <span class="fw-semibold small">View Equipment</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('vehicles.index') }}" class="flame-card dashboard-quick-access-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
            <div class="d-flex align-items-center gap-3">
                <span class="flame-kpi-icon"><i class="bi bi-truck" aria-hidden="true"></i></span>
                <span class="fw-semibold small">View Vehicles</span>
            </div>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('inspections.index') }}" class="flame-card dashboard-quick-access-card p-3 d-flex align-items-center justify-content-between text-decoration-none text-dark">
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
