@extends('layouts.app')

@section('title', auth()->user()->isOfficer() ? 'Issue Reports Queue' : 'My Submissions')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">{{ auth()->user()->isOfficer() ? 'Issue Reports Review Queue' : 'My Issue Submissions' }}</h1>
        <p class="text-muted small mb-0">
            {{ auth()->user()->isOfficer() ? 'Review reported equipment and vehicle issues submitted by brigade members.' : 'Track the status and Officer review remarks for your submitted reports.' }}
        </p>
    </div>
    <a href="{{ route('issue-reports.create') }}" class="btn btn-flame">
        <i class="bi bi-exclamation-triangle me-1"></i>Report an Issue
    </a>
</div>

<form method="GET" action="{{ route('issue-reports.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-4">
            <label for="q" class="form-label small text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Title or description">
        </div>
        <div class="col-6 col-lg-2">
            <label for="status" class="form-label small text-muted mb-1">Report Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(\App\Models\IssueReport::STATUSES as $key => $label)
                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="severity" class="form-label small text-muted mb-1">Severity</label>
            <select id="severity" name="severity" class="form-select">
                <option value="">All severities</option>
                @foreach(\App\Models\IssueReport::SEVERITIES as $key => $label)
                    <option value="{{ $key }}" {{ $severity === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-lg-2">
            <label for="sort" class="form-label small text-muted mb-1">Sort by</label>
            <select id="sort" name="sort" class="form-select">
                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest first</option>
                <option value="severity" {{ $sort === 'severity' ? 'selected' : '' }}>Highest severity first</option>
            </select>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($search !== '' || $status !== '' || $severity !== '' || $sort !== 'newest')
                <a href="{{ route('issue-reports.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table flame-data-table--issues mb-0">
            <thead class="table-light">
                <tr>
                    <th>Title</th>
                    <th>Asset</th>
                    <th>Severity</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>
                            <a href="{{ route('issue-reports.show', $report) }}" class="text-decoration-none fw-semibold text-dark">
                                {{ $report->title }}
                            </a>
                            @if($report->photo_path)
                                <i class="bi bi-image text-muted ms-1" title="Has photo attachment"></i>
                            @endif
                        </td>
                        <td>
                            <div class="flame-asset-cell">
                                @if($report->equipment)
                                    <span class="flame-asset-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
                                    <span>
                                        <span class="d-block small fw-semibold text-dark">{{ $report->equipment->asset_code }} &middot; {{ $report->equipment->name }}</span>
                                        <span class="d-block small text-muted">Equipment</span>
                                    </span>
                                @elseif($report->vehicle)
                                    <span class="flame-asset-icon" aria-hidden="true"><i class="bi bi-truck"></i></span>
                                    <span>
                                        <span class="d-block small fw-semibold text-dark">{{ $report->vehicle->unit_code }} &middot; {{ $report->vehicle->name }}</span>
                                        <span class="d-block small text-muted">Vehicle</span>
                                    </span>
                                @else
                                    <span class="small text-muted">Unknown Asset</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($report->severity)
                                @php
                                    $sevClass = match($report->severity) {
                                        'high' => 'bg-danger-subtle text-danger',
                                        'medium' => 'bg-warning-subtle text-warning-emphasis',
                                        default => 'bg-secondary-subtle text-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $sevClass }}">{{ \App\Models\IssueReport::SEVERITIES[$report->severity] ?? $report->severity }}</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $statusClass = match($report->report_status) {
                                    'approved' => 'bg-success-subtle text-success',
                                    'rejected' => 'bg-danger-subtle text-danger',
                                    'under_review' => 'bg-info-subtle text-info-emphasis',
                                    default => 'bg-warning-subtle text-warning-emphasis',
                                };
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ \App\Models\IssueReport::STATUSES[$report->report_status] ?? $report->report_status }}</span>
                        </td>
                        <td>
                            <span class="d-block small text-dark">{{ $report->submitted_at->format('M d, Y') }}</span>
                            <span class="d-block small text-muted">{{ $report->submitted_at->format('H:i') }}
                            @if(auth()->user()->isOfficer())
                                · by {{ $report->submitter?->displayName() }}
                            @endif
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('issue-reports.show', $report) }}" class="btn btn-sm btn-outline-secondary">
                                {{ auth()->user()->isOfficer() ? 'Review' : 'View' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            @if($search !== '' || $status !== '' || $severity !== '')
                                No issue reports match your filter.
                            @else
                                No issue reports submitted yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reports->hasPages())
        <div class="p-3 border-top">{{ $reports->links() }}</div>
    @endif
</div>
@endsection
