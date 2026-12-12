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
        @include('dashboard.partials.quick-actions')
    </div>

    @include('dashboard.partials.overview-summary')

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
