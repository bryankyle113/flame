@extends('layouts.app')

@section('title', 'Issue Report #'.$issueReport->id)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">Issue Report #{{ $issueReport->id }} &bull; {{ $issueReport->assetLabel() }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $issueReport->title }}</h1>
    </div>
    <a href="{{ route('issue-reports.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
</div>

<div class="row g-4">
    <div class="col-12 {{ auth()->user()->isOfficer() ? 'col-lg-7' : '' }}">
        <div class="flame-card p-4 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @php
                    $statusClass = match($issueReport->report_status) {
                        'approved' => 'bg-success-subtle text-success',
                        'rejected' => 'bg-danger-subtle text-danger',
                        'under_review' => 'bg-info-subtle text-info-emphasis',
                        default => 'bg-warning-subtle text-warning-emphasis',
                    };
                @endphp
                <span class="badge {{ $statusClass }} fs-6">
                    {{ \App\Models\IssueReport::STATUSES[$issueReport->report_status] ?? $issueReport->report_status }}
                </span>
                @if($issueReport->severity)
                    <span class="badge bg-secondary-subtle text-secondary fs-6">
                        Severity: {{ \App\Models\IssueReport::SEVERITIES[$issueReport->severity] ?? $issueReport->severity }}
                    </span>
                @endif
            </div>

            <div class="mb-3">
                <div class="text-muted small">Description</div>
                <div class="mt-1" style="white-space: pre-line;">{{ $issueReport->description }}</div>
            </div>

            @if($asset)
                @php
                    $isEquipment = $issueReport->equipment !== null;
                    $conditionLabels = $isEquipment ? \App\Models\Equipment::CONDITIONS : \App\Models\Vehicle::CONDITIONS;
                    $availabilityLabels = $isEquipment ? \App\Models\Equipment::AVAILABILITIES : \App\Models\Vehicle::AVAILABILITIES;
                    $assetRoute = $isEquipment ? 'equipment.show' : 'vehicles.show';
                @endphp
                <div class="border-top pt-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Linked asset</h2>
                        <a href="{{ route($assetRoute, $asset) }}" class="small text-decoration-none">View asset record</a>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6">
                            <div class="text-muted">Condition</div>
                            <div class="fw-semibold">{{ $conditionLabels[$asset->condition_status] ?? $asset->condition_status }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Availability</div>
                            <div class="fw-semibold">{{ $availabilityLabels[$asset->availability_status] ?? $asset->availability_status }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Next inspection</div>
                            <div class="fw-semibold">{{ $asset->next_inspection_due?->format('M d, Y') ?? 'Not scheduled' }}</div>
                        </div>
                    </div>

                    @if($asset->inspections->isNotEmpty() || $asset->maintenanceRecords->isNotEmpty())
                        <div class="row g-3 mt-1">
                            @if($asset->inspections->isNotEmpty())
                                <div class="col-12 col-md-6">
                                    <h3 class="small fw-semibold mb-2">Recent inspections</h3>
                                    @foreach($asset->inspections as $inspection)
                                        <a href="{{ route('inspections.show', $inspection) }}" class="d-block small text-decoration-none mb-1">
                                            {{ $inspection->scheduled_date->format('M d, Y') }}
                                            &middot;
                                            {{ $inspection->result ? (\App\Models\Inspection::RESULTS[$inspection->result] ?? $inspection->result) : ($inspection->isOverdue() ? 'Overdue' : 'Scheduled') }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                            @if($asset->maintenanceRecords->isNotEmpty())
                                <div class="col-12 col-md-6">
                                    <h3 class="small fw-semibold mb-2">Recent maintenance</h3>
                                    @foreach($asset->maintenanceRecords as $maintenance)
                                        <a href="{{ route('maintenance.show', $maintenance) }}" class="d-block small text-decoration-none mb-1">
                                            {{ $maintenance->scheduled_date?->format('M d, Y') ?? 'Date not set' }}
                                            &middot;
                                            {{ \App\Models\MaintenanceRecord::STATUSES[$maintenance->status] ?? ucfirst($maintenance->status) }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="small text-muted mt-3">No inspection or maintenance history recorded.</div>
                    @endif
                </div>
            @endif

            <div class="row g-3 small text-muted border-top pt-3">
                <div class="col-6">
                    <strong>Submitted by:</strong> {{ $issueReport->submitter?->displayName() }}
                </div>
                <div class="col-6">
                    <strong>Submitted at:</strong> {{ $issueReport->submitted_at->format('M d, Y H:i') }}
                </div>
                @if($issueReport->reviewed_at)
                    <div class="col-6">
                        <strong>Reviewed by:</strong> {{ $issueReport->reviewer?->displayName() ?? '—' }}
                    </div>
                    <div class="col-6">
                        <strong>Reviewed at:</strong> {{ $issueReport->reviewed_at->format('M d, Y H:i') }}
                    </div>
                    <div class="col-12">
                        <strong>Review Remarks:</strong> {{ $issueReport->review_remarks ?: 'None' }}
                    </div>
                @endif
            </div>

            @if($issueReport->photo_path || $issueReport->photo_data)
                <div class="mt-4 border-top pt-3">
                    <div class="text-muted small mb-2">Attached Photo</div>
                    <img src="{{ route('issue-reports.photo', $issueReport) }}" alt="Issue attachment" class="img-fluid rounded border" style="max-height: 360px;">
                </div>
            @endif
        </div>
    </div>

    @if(auth()->user()->isOfficer())
        <div class="col-12 col-lg-5">
            <div class="flame-card p-4">
                <h2 class="h6 fw-bold mb-3">Officer Review</h2>
                <form method="POST" action="{{ route('issue-reports.review', $issueReport) }}" data-confirm="Save this issue report decision?">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="report_status" class="form-label">Decision / Status <span class="text-danger">*</span></label>
                        <select id="report_status" name="report_status" class="form-select" required>
                            <option value="under_review" {{ old('report_status', $issueReport->report_status) === 'under_review' ? 'selected' : '' }}>Under Review</option>
                            <option value="approved" {{ old('report_status', $issueReport->report_status) === 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ old('report_status', $issueReport->report_status) === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="update_asset_condition" class="form-label">Update Official Asset Condition (optional, when Approved)</label>
                        <select id="update_asset_condition" name="update_asset_condition" class="form-select">
                            <option value="">Do not change asset condition</option>
                            @foreach(\App\Models\Equipment::CONDITIONS as $key => $label)
                                <option value="{{ $key }}" {{ old('update_asset_condition') === $key ? 'selected' : '' }}>Set to {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="review_remarks" class="form-label">Review Remarks</label>
                        <textarea id="review_remarks" name="review_remarks" rows="3" class="form-control" placeholder="Required if rejecting...">{{ old('review_remarks', $issueReport->review_remarks) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-flame w-100">Save Review</button>
                </form>

                @if($issueReport->report_status === \App\Models\IssueReport::STATUS_APPROVED)
                    <hr class="my-3">
                    <a href="{{ route('maintenance.create', ['issue_report_id' => $issueReport->id]) }}" class="btn btn-outline-primary w-100 btn-sm">
                        <i class="bi bi-wrench-adjustable me-1"></i>Create Linked Maintenance Record
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
