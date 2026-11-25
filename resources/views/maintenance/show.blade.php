@extends('layouts.app')

@section('title', 'Maintenance #'.$maintenance->id)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">Maintenance #{{ $maintenance->id }} &bull; {{ \App\Models\MaintenanceRecord::TYPES[$maintenance->maintenance_type] ?? $maintenance->maintenance_type }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $maintenance->assetLabel() }}</h1>
    </div>
    <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary btn-sm">Back to Maintenance</a>
</div>

<div class="row g-4">
    <div class="col-12 {{ auth()->user()->isOfficer() ? 'col-lg-7' : '' }}">
        <div class="flame-card p-4">
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <div class="text-muted small">Status</div>
                    <div class="fw-semibold">{{ \App\Models\MaintenanceRecord::STATUSES[$maintenance->status] ?? $maintenance->status }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Scheduled Date</div>
                    <div class="fw-semibold">{{ $maintenance->scheduled_date?->format('M d, Y') ?? '—' }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Started At</div>
                    <div class="fw-semibold">{{ $maintenance->started_at?->format('M d, Y H:i') ?? '—' }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Completed At</div>
                    <div class="fw-semibold">{{ $maintenance->completed_at?->format('M d, Y H:i') ?? '—' }}</div>
                </div>
                @if($maintenance->issueReport)
                    <div class="col-12">
                        <div class="text-muted small">Linked Issue Report</div>
                        <a href="{{ route('issue-reports.show', $maintenance->issueReport) }}">
                            #{{ $maintenance->issueReport->id }} — {{ $maintenance->issueReport->title }}
                        </a>
                    </div>
                @endif
                <div class="col-12">
                    <div class="text-muted small">Work Details</div>
                    <div style="white-space: pre-line;">{{ $maintenance->work_details }}</div>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->isOfficer())
        <div class="col-12 col-lg-5">
            <div class="flame-card p-4">
                <h2 class="h6 fw-bold mb-3">Update Maintenance Progress</h2>
                <form method="POST" action="{{ route('maintenance.updateStatus', $maintenance) }}" data-confirm="Update this maintenance status?">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach(\App\Models\MaintenanceRecord::STATUSES as $key => $label)
                                <option value="{{ $key }}" {{ old('status', $maintenance->status) === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="asset_condition" class="form-label small">Asset Condition (optional)</label>
                            <select id="asset_condition" name="asset_condition" class="form-select form-select-sm">
                                <option value="">Keep current</option>
                                @foreach(\App\Models\Equipment::CONDITIONS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="asset_availability" class="form-label small">Asset Availability (optional)</label>
                            <select id="asset_availability" name="asset_availability" class="form-select form-select-sm">
                                <option value="">Keep current</option>
                                @foreach(\App\Models\Equipment::AVAILABILITIES as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="work_details" class="form-label">Work Details <span class="text-danger">*</span></label>
                        <textarea id="work_details" name="work_details" rows="3" class="form-control" required>{{ old('work_details', $maintenance->work_details) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-flame w-100">Update Maintenance</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
