@extends('layouts.app')

@section('title', 'Equipment')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Equipment</h1>
        <p class="text-muted small mb-0">Serialized brigade equipment and inspection readiness.</p>
    </div>
    @if(auth()->user()->isOfficer())
        <a href="{{ route('equipment.create') }}" class="btn btn-flame">
            <i class="bi bi-plus-lg me-1"></i>Add Equipment
        </a>
    @endif
</div>

<form method="GET" action="{{ route('equipment.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="q" class="form-label small text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Asset code, name, category, or serial">
        </div>
        <div class="col-6 col-lg-3">
            <label for="condition" class="form-label small text-muted mb-1">Condition</label>
            <select id="condition" name="condition" class="form-select">
                <option value="">All conditions</option>
                @foreach(\App\Models\Equipment::CONDITIONS as $key => $label)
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
                <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="flame-table-meta border-bottom text-muted small">{{ $items->total() }} equipment record(s) found</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table flame-data-table--equipment mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-nowrap">Asset Code</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Condition</th>
                    <th>Availability</th>
                    <th>Next Inspection</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $item->asset_code }}</td>
                        <td>
                            <a href="{{ route('equipment.show', $item) }}" class="text-decoration-none fw-semibold text-dark">
                                {{ $item->name }}
                            </a>
                        </td>
                        <td class="text-muted small">{{ $item->category }}</td>
                        <td>
                            @php
                                $condClass = match($item->condition_status) {
                                    'good' => 'bg-success-subtle text-success',
                                    'needs_repair' => 'bg-warning-subtle text-warning-emphasis',
                                    default => 'bg-danger-subtle text-danger',
                                };
                            @endphp
                            <span class="badge {{ $condClass }}">{{ \App\Models\Equipment::CONDITIONS[$item->condition_status] ?? $item->condition_status }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $item->availability_status === 'available' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ \App\Models\Equipment::AVAILABILITIES[$item->availability_status] ?? $item->availability_status }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $item->next_inspection_due?->format('M d, Y') ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('equipment.show', $item) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @if(auth()->user()->isOfficer())
                                <a href="{{ route('equipment.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            @if($search !== '' || $condition !== '' || $showArchived)
                                No equipment records match your filter.
                            @else
                                No equipment records yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
        <div class="p-3 border-top">{{ $items->links() }}</div>
    @endif
</div>
@endsection
