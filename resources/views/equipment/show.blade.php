@extends('layouts.app')

@section('title', $equipment->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">{{ $equipment->asset_code }} &bull; {{ $equipment->category }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $equipment->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        @if(auth()->user()->isOfficer())
            <a href="{{ route('equipment.edit', $equipment) }}" class="btn btn-flame btn-sm">Edit</a>
            <form method="POST" action="{{ route('equipment.archive', $equipment) }}" class="m-0">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    {{ $equipment->is_archived ? 'Restore' : 'Archive' }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="flame-card p-4">
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="text-muted small">Serial Number</div>
            <div class="fw-semibold">{{ $equipment->serial_number ?: '—' }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Condition</div>
            <div class="fw-semibold">{{ \App\Models\Equipment::CONDITIONS[$equipment->condition_status] ?? $equipment->condition_status }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Availability</div>
            <div class="fw-semibold">{{ \App\Models\Equipment::AVAILABILITIES[$equipment->availability_status] ?? $equipment->availability_status }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Inspection Interval</div>
            <div class="fw-semibold">{{ $equipment->inspection_interval_days ? $equipment->inspection_interval_days.' days' : '—' }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Next Inspection Due</div>
            <div class="fw-semibold">{{ $equipment->next_inspection_due?->format('M d, Y') ?? '—' }}</div>
        </div>
        <div class="col-12">
            <div class="text-muted small">Notes</div>
            <div>{{ $equipment->notes ?: 'No notes recorded.' }}</div>
        </div>
    </div>
</div>
@endsection
