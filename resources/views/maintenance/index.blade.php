@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Maintenance Records</h1>
        <p class="text-muted small mb-0">Preventive and corrective maintenance activities across equipment and vehicles.</p>
    </div>
    @if(auth()->user()->isOfficer())
        <a href="{{ route('maintenance.create') }}" class="btn btn-flame">
            <i class="bi bi-wrench-adjustable me-1"></i>New Maintenance Record
        </a>
    @endif
</div>

<form method="GET" action="{{ route('maintenance.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
            <label for="type" class="form-label small text-muted mb-1">Type</label>
            <select id="type" name="type" class="form-select">
                <option value="">All types</option>
                @foreach(\App\Models\MaintenanceRecord::TYPES as $key => $label)
                    <option value="{{ $key }}" {{ $type === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label for="status" class="form-label small text-muted mb-1">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(\App\Models\MaintenanceRecord::STATUSES as $key => $label)
                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($type !== '' || $status !== '')
                <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table flame-data-table--maintenance mb-0">
            <thead class="table-light">
                <tr>
                    <th>Asset</th>
                    <th>Type</th>
                    <th>Scheduled</th>
                    <th>Status</th>
                    <th>Linked Issue</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td>
                            <div class="flame-asset-cell">
                                @if($record->equipment)
                                    <span class="flame-asset-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
                                    <span>
                                        <span class="d-block small fw-semibold text-dark">{{ $record->equipment->asset_code }} &middot; {{ $record->equipment->name }}</span>
                                        <span class="d-block small text-muted">Equipment</span>
                                    </span>
                                @elseif($record->vehicle)
                                    <span class="flame-asset-icon" aria-hidden="true"><i class="bi bi-truck"></i></span>
                                    <span>
                                        <span class="d-block small fw-semibold text-dark">{{ $record->vehicle->unit_code }} &middot; {{ $record->vehicle->name }}</span>
                                        <span class="d-block small text-muted">Vehicle</span>
                                    </span>
                                @else
                                    <span class="small text-muted">Unknown Asset</span>
                                @endif
                            </div>
                        </td>
                        <td class="small">{{ \App\Models\MaintenanceRecord::TYPES[$record->maintenance_type] ?? $record->maintenance_type }}</td>
                        <td class="small text-muted">{{ $record->scheduled_date?->format('M d, Y') ?? '—' }}</td>
                        <td>
                            @php
                                $stClass = match($record->status) {
                                    'completed' => 'bg-success-subtle text-success',
                                    'in_progress' => 'bg-primary-subtle text-primary',
                                    'cancelled' => 'bg-secondary-subtle text-secondary',
                                    default => 'bg-warning-subtle text-warning-emphasis',
                                };
                            @endphp
                            <span class="badge {{ $stClass }}">{{ \App\Models\MaintenanceRecord::STATUSES[$record->status] ?? $record->status }}</span>
                        </td>
                        <td class="small">
                            @if($record->issueReport)
                                <a href="{{ route('issue-reports.show', $record->issueReport) }}">#{{ $record->issueReport->id }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('maintenance.show', $record) }}" class="btn btn-sm btn-outline-secondary">
                                {{ auth()->user()->isOfficer() ? 'Manage' : 'View' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No maintenance records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
        <div class="p-3 border-top">{{ $records->links() }}</div>
    @endif
</div>
@endsection
