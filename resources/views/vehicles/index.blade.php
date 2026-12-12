@extends('layouts.app')

@section('title', 'Vehicles')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Vehicles</h1>
        <p class="text-muted small mb-0">Brigade fire &amp; rescue vehicles, condition, and inspection schedules.</p>
    </div>
    @if(auth()->user()->isOfficer())
        <a href="{{ route('vehicles.create') }}" class="btn btn-flame">
            <i class="bi bi-plus-lg me-1"></i>Add Vehicle
        </a>
    @endif
</div>

<form method="GET" action="{{ route('vehicles.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="q" class="form-label small text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Unit code, name, plate number, or type">
        </div>
        <div class="col-6 col-lg-3">
            <label for="condition" class="form-label small text-muted mb-1">Condition</label>
            <select id="condition" name="condition" class="form-select">
                <option value="">All conditions</option>
                @foreach(\App\Models\Vehicle::CONDITIONS as $key => $label)
                    <option value="{{ $key }}" {{ $condition === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="archived" name="archived" value="1" {{ $showArchived ? 'checked' : '' }}>
                <label class="form-check-label small" for="archived">Archived</label>
            </div>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($search !== '' || $condition !== '' || $showArchived)
                <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="flame-table-meta border-bottom text-muted small">{{ $vehicles->total() }} vehicle record(s) found</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table flame-data-table--vehicles mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-nowrap">Unit Code</th>
                    <th>Name</th>
                    <th>Plate No.</th>
                    <th>Type</th>
                    <th>Condition</th>
                    <th>Availability</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicles as $vehicle)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $vehicle->unit_code }}</td>
                        <td>
                            <a href="{{ route('vehicles.show', $vehicle) }}" class="text-decoration-none fw-semibold text-dark">
                                {{ $vehicle->name }}
                            </a>
                        </td>
                        <td class="small text-muted">{{ $vehicle->plate_number ?: '—' }}</td>
                        <td class="small text-muted">{{ $vehicle->vehicle_type }}</td>
                        <td>
                            @php
                                $condClass = match($vehicle->condition_status) {
                                    'good' => 'bg-success-subtle text-success',
                                    'needs_repair' => 'bg-warning-subtle text-warning-emphasis',
                                    default => 'bg-danger-subtle text-danger',
                                };
                            @endphp
                            <span class="badge {{ $condClass }}">{{ \App\Models\Vehicle::CONDITIONS[$vehicle->condition_status] ?? $vehicle->condition_status }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $vehicle->availability_status === 'available' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ \App\Models\Vehicle::AVAILABILITIES[$vehicle->availability_status] ?? $vehicle->availability_status }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @if(auth()->user()->isOfficer())
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            @if($search !== '' || $condition !== '' || $showArchived)
                                No vehicles match your filter.
                            @else
                                No vehicles recorded yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($vehicles->hasPages())
        <div class="p-3 border-top">{{ $vehicles->links() }}</div>
    @endif
</div>
@endsection
