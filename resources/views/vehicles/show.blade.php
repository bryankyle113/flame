@extends('layouts.app')

@section('title', $vehicle->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">{{ $vehicle->unit_code }} &bull; {{ $vehicle->vehicle_type }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $vehicle->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        @if(auth()->user()->isOfficer())
            <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-flame btn-sm">Edit</a>
            <form method="POST" action="{{ route('vehicles.archive', $vehicle) }}" class="m-0" data-confirm="{{ $vehicle->is_archived ? 'Restore this vehicle?' : 'Archive this vehicle?' }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    {{ $vehicle->is_archived ? 'Restore' : 'Archive' }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="flame-card p-4">
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="text-muted small">Plate Number</div>
            <div class="fw-semibold">{{ $vehicle->plate_number ?: '—' }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Condition</div>
            <div class="fw-semibold">{{ \App\Models\Vehicle::CONDITIONS[$vehicle->condition_status] ?? $vehicle->condition_status }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Availability</div>
            <div class="fw-semibold">{{ \App\Models\Vehicle::AVAILABILITIES[$vehicle->availability_status] ?? $vehicle->availability_status }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Inspection Interval</div>
            <div class="fw-semibold">{{ $vehicle->inspection_interval_days ? $vehicle->inspection_interval_days.' days' : '—' }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Next Inspection Due</div>
            <div class="fw-semibold">{{ $vehicle->next_inspection_due?->format('M d, Y') ?? '—' }}</div>
        </div>
        <div class="col-12">
            <div class="text-muted small">Notes</div>
            <div>{{ $vehicle->notes ?: 'No notes recorded.' }}</div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-12 col-lg-4">
        <div class="flame-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Inspection History</h2>
            @forelse($vehicle->inspections as $inspection)
                <div class="border-bottom py-2">
                    <a href="{{ route('inspections.show', $inspection) }}" class="text-decoration-none fw-semibold">
                        {{ $inspection->scheduled_date->format('M d, Y') }}
                    </a>
                    <div class="small text-muted">{{ $inspection->isCompleted() ? 'Completed — '.($inspection->result ?? 'Recorded') : 'Pending / Scheduled' }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No inspections recorded.</p>
            @endforelse
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="flame-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Maintenance History</h2>
            @forelse($vehicle->maintenanceRecords as $maintenance)
                <div class="border-bottom py-2">
                    <a href="{{ route('maintenance.show', $maintenance) }}" class="text-decoration-none fw-semibold">
                        {{ $maintenance->maintenance_type === 'preventive' ? 'Preventive' : 'Corrective' }}
                    </a>
                    <div class="small text-muted">{{ ucfirst($maintenance->status) }} — {{ $maintenance->scheduled_date?->format('M d, Y') ?? 'No date set' }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No maintenance recorded.</p>
            @endforelse
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="flame-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Issue Reports</h2>
            @forelse($vehicle->issueReports as $report)
                <div class="border-bottom py-2">
                    <a href="{{ route('issue-reports.show', $report) }}" class="text-decoration-none fw-semibold">
                        {{ $report->title }}
                    </a>
                    <div class="small text-muted">{{ \App\Models\IssueReport::STATUSES[$report->report_status] ?? $report->report_status }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No issue reports submitted.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
