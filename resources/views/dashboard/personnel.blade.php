@extends('layouts.app')

@section('title', 'Personnel Dashboard')

@section('content')
<div class="officer-dashboard-header dashboard-personnel-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="text-danger fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">Brigade Member Portal</div>
        <h1 class="h3 fw-bold mb-1">Welcome, {{ $user->displayName() }}</h1>
        <div class="text-muted small">{{ now()->format('l, F j, Y') }} &bull; Gaffud Fire &amp; Rescue Brigade</div>
    </div>
    @include('dashboard.partials.quick-actions')
</div>

<aside class="dashboard-operational-notice mb-4" aria-label="Operational notice">
    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
    <div>
        <div class="fw-semibold small">Urgent safety issues must still be reported verbally</div>
        <p class="small mb-0">FLAME reporting does not replace immediate verbal or established emergency communication for urgent safety concerns.</p>
    </div>
</aside>

@include('dashboard.partials.overview-summary')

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
