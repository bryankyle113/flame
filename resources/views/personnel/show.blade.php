@extends('layouts.app')

@section('title', $personnel->full_name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">{{ $personnel->badge_number ?: 'No badge' }} &bull; {{ $personnel->rank_or_position ?: 'Volunteer' }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $personnel->full_name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('personnel.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        @if($isOfficer)
            <a href="{{ route('personnel.edit', $personnel) }}" class="btn btn-flame btn-sm">Edit</a>
            <form method="POST" action="{{ route('personnel.active', $personnel) }}" class="m-0" data-confirm="{{ $personnel->is_active ? 'Deactivate this personnel record?' : 'Activate this personnel record?' }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    {{ $personnel->is_active ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="flame-card p-4 mb-4">
    <div class="row g-3">
        <div class="col-6 col-md-4">
            <div class="text-muted small">Availability</div>
            <div class="fw-semibold">{{ \App\Models\Personnel::AVAILABILITIES[$personnel->availability_status] ?? $personnel->availability_status }}</div>
        </div>
        <div class="col-6 col-md-4">
            <div class="text-muted small">Login Account</div>
            <div class="fw-semibold">{{ $personnel->user?->username ?? 'None' }}</div>
        </div>
        @if($isOfficer || auth()->user()->personnel_id === $personnel->id)
            <div class="col-12 col-md-4">
                <div class="text-muted small">Contact Number</div>
                <div class="fw-semibold">{{ $personnel->contact_number ?: '—' }}</div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Notes</div>
                <div>{{ $personnel->notes ?: 'No notes recorded.' }}</div>
            </div>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-12 {{ $isOfficer ? 'col-lg-7' : '' }}">
        <div class="flame-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Duty &amp; Assignment History</h2>
            @forelse($personnel->assignments as $assignment)
                <div class="border-bottom pb-2 mb-2">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold">{{ $assignment->title }}</span>
                        <span class="small text-muted">
                            {{ $assignment->assigned_at->format('M d, Y') }}
                            @if($assignment->ended_at)
                                &ndash; {{ $assignment->ended_at->format('M d, Y') }}
                            @endif
                        </span>
                    </div>
                    @if($assignment->shift_or_schedule)
                        <div class="small text-muted">Schedule: {{ $assignment->shift_or_schedule }}</div>
                    @endif
                    @if($assignment->notes)
                        <div class="small mt-1">{{ $assignment->notes }}</div>
                    @endif
                </div>
            @empty
                <p class="text-muted small mb-0">No assignments recorded yet.</p>
            @endforelse
        </div>
    </div>

    @if($isOfficer)
        <div class="col-12 col-lg-5">
            <div class="flame-card p-4">
                <h2 class="h6 fw-bold mb-3">Record Assignment</h2>
                <form method="POST" action="{{ route('personnel.assignments.store', $personnel) }}">
                    @csrf
                    <div class="mb-2">
                        <label for="title" class="form-label small">Assignment Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control form-control-sm" required placeholder="e.g. Engine 1 Crew">
                    </div>
                    <div class="mb-2">
                        <label for="shift_or_schedule" class="form-label small">Shift / Schedule</label>
                        <input type="text" id="shift_or_schedule" name="shift_or_schedule" class="form-control form-control-sm" placeholder="e.g. Weekend Day Shift">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="assigned_at" class="form-label small">Start Date <span class="text-danger">*</span></label>
                            <input type="date" id="assigned_at" name="assigned_at" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label for="ended_at" class="form-label small">End Date</label>
                            <input type="date" id="ended_at" name="ended_at" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="assign_notes" class="form-label small">Notes</label>
                        <textarea id="assign_notes" name="notes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <button type="submit" class="btn btn-flame btn-sm w-100">Add Assignment</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
