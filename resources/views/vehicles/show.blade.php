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
            <form method="POST" action="{{ route('vehicles.archive', $vehicle) }}" class="m-0">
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
@endsection
