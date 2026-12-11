@extends('layouts.app')

@section('title', 'Inspections')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Inspections</h1>
        <p class="text-muted small mb-0">Scheduled, overdue, and historical equipment &amp; vehicle inspections.</p>
    </div>
    @if(auth()->user()->isOfficer())
        <a href="{{ route('inspections.create') }}" class="btn btn-flame">
            <i class="bi bi-calendar-plus me-1"></i>Schedule Inspection
        </a>
    @endif
</div>

<div class="btn-group inspection-filter-group mb-3" role="group" aria-label="Inspection views">
    <a href="{{ route('inspections.index', ['filter' => 'needs_attention']) }}" class="btn btn-sm {{ $filter === 'needs_attention' ? 'btn-danger' : 'btn-outline-secondary' }}">Needs attention</a>
    <a href="{{ route('inspections.index', ['filter' => 'scheduled']) }}" class="btn btn-sm {{ $filter === 'scheduled' ? 'btn-danger' : 'btn-outline-secondary' }}">Scheduled</a>
    <a href="{{ route('inspections.index', ['filter' => 'recently_completed']) }}" class="btn btn-sm {{ $filter === 'recently_completed' ? 'btn-danger' : 'btn-outline-secondary' }}">Recently completed</a>
    <a href="{{ route('inspections.index', ['filter' => 'all']) }}" class="btn btn-sm {{ $filter === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
</div>

<div class="flame-card overflow-hidden">
    <div class="px-3 py-2 border-bottom text-muted small">{{ $inspections->total() }} inspection record(s) found</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Asset</th>
                    <th>Scheduled Date</th>
                    <th>Inspection Date</th>
                    <th>Result / Status</th>
                    <th>Recorded By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inspections as $inspection)
                    <tr>
                        <td class="fw-semibold">{{ $inspection->assetLabel() }}</td>
                        <td class="small">{{ $inspection->scheduled_date->format('M d, Y') }}</td>
                        <td class="small text-muted">{{ $inspection->inspection_date?->format('M d, Y') ?? '—' }}</td>
                        <td>
                            @if($inspection->isCompleted())
                                @php
                                    $resClass = match($inspection->result) {
                                        'passed' => 'bg-success-subtle text-success',
                                        'needs_attention' => 'bg-warning-subtle text-warning-emphasis',
                                        default => 'bg-danger-subtle text-danger',
                                    };
                                @endphp
                                <span class="badge {{ $resClass }}">{{ \App\Models\Inspection::RESULTS[$inspection->result] ?? $inspection->result }}</span>
                            @elseif($inspection->isOverdue())
                                <span class="badge bg-danger-subtle text-danger">Overdue</span>
                            @else
                                <span class="badge bg-info-subtle text-info-emphasis">Scheduled</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $inspection->recorder?->displayName() ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('inspections.show', $inspection) }}" class="btn btn-sm btn-outline-secondary">
                                {{ ! $inspection->isCompleted() ? 'Record' : 'View' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No inspections found for this view.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($inspections->hasPages())
        <div class="p-3 border-top">{{ $inspections->links() }}</div>
    @endif
</div>
@endsection
