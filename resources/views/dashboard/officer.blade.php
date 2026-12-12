@extends('layouts.app')

@section('title', 'Station Dashboard')

@section('content')
<div class="officer-dashboard">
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

    @include('dashboard.partials.overview-summary')
    @include('dashboard.partials.kpi-cards')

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
