@extends('layouts.app')

@section('title', 'Personnel')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Personnel</h1>
        <p class="text-muted small mb-0">Brigade members, availability, and duty assignments.</p>
    </div>
    @if(auth()->user()->isOfficer())
        <a href="{{ route('personnel.create') }}" class="btn btn-flame">
            <i class="bi bi-person-plus me-1"></i>Add Personnel
        </a>
    @endif
</div>

<form method="GET" action="{{ route('personnel.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="q" class="form-label small text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Name, badge number, or rank/position">
        </div>
        <div class="col-6 col-lg-3">
            <label for="availability" class="form-label small text-muted mb-1">Availability</label>
            <select id="availability" name="availability" class="form-select">
                <option value="">All statuses</option>
                @foreach(\App\Models\Personnel::AVAILABILITIES as $key => $label)
                    <option value="{{ $key }}" {{ $availability === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="inactive" name="inactive" value="1" {{ $showInactive ? 'checked' : '' }}>
                <label class="form-check-label small" for="inactive">Inactive</label>
            </div>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($search !== '' || $availability !== '' || $showInactive)
                <a href="{{ route('personnel.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-nowrap">Badge No.</th>
                    <th>Full Name</th>
                    <th>Rank / Position</th>
                    <th>Availability</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($personnel as $person)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $person->badge_number ?: '—' }}</td>
                        <td>
                            <a href="{{ route('personnel.show', $person) }}" class="text-decoration-none fw-semibold text-dark">
                                {{ $person->full_name }}
                            </a>
                        </td>
                        <td class="small text-muted">{{ $person->rank_or_position ?: '—' }}</td>
                        <td>
                            @php
                                $availClass = match($person->availability_status) {
                                    'available' => 'bg-success-subtle text-success',
                                    'on_duty' => 'bg-primary-subtle text-primary',
                                    default => 'bg-secondary-subtle text-secondary',
                                };
                            @endphp
                            <span class="badge {{ $availClass }}">{{ \App\Models\Personnel::AVAILABILITIES[$person->availability_status] ?? $person->availability_status }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('personnel.show', $person) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @if(auth()->user()->isOfficer())
                                <a href="{{ route('personnel.edit', $person) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            @if($search !== '' || $availability !== '' || $showInactive)
                                No personnel records match your filter.
                            @else
                                No personnel records yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($personnel->hasPages())
        <div class="p-3 border-top">{{ $personnel->links() }}</div>
    @endif
</div>
@endsection
