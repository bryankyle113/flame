@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Management Reports</h1>
        <p class="text-muted small mb-0">Operational summaries derived from records entered into FLAME.</p>
    </div>
    <div class="flame-report-actions d-flex flex-wrap gap-2">
        <a href="{{ route('officer.reports.export', ['type' => 'equipment']) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Equipment CSV
        </a>
        <a href="{{ route('officer.reports.export', ['type' => 'supplies', 'from' => $from, 'to' => $to]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Supplies CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-flame btn-sm">
            <i class="bi bi-printer me-1"></i>Print
        </button>
    </div>
</div>

<form method="GET" action="{{ route('officer.reports.index') }}" class="flame-card flame-list-filters p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-lg-4">
            <label for="from" class="form-label small text-muted mb-1">From Date</label>
            <input type="date" id="from" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <label for="to" class="form-label small text-muted mb-1">To Date</label>
            <input type="date" id="to" name="to" value="{{ $to }}" class="form-control">
        </div>
        <div class="col-12 col-lg-4 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Apply Range</button>
            <a href="{{ route('officer.reports.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-4 flame-report-summary">
    <div class="col-12 col-xl-7">
        <div class="flame-card flame-report-panel p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Equipment &amp; Vehicle Condition</h2>
            <div class="row g-3">
                <div class="col-6">
                    <div class="flame-report-group-title">Equipment <span>({{ $equipmentSummary['total'] }})</span></div>
                    <ul class="flame-report-metrics list-unstyled small mt-2 mb-0">
                        <li><span>Good</span><strong>{{ $equipmentSummary['good'] }}</strong></li>
                        <li><span>Needs Repair</span><strong>{{ $equipmentSummary['needs_repair'] }}</strong></li>
                        <li><span>Damaged</span><strong>{{ $equipmentSummary['damaged'] }}</strong></li>
                    </ul>
                </div>
                <div class="col-6">
                    <div class="flame-report-group-title">Vehicles <span>({{ $vehicleSummary['total'] }})</span></div>
                    <ul class="flame-report-metrics list-unstyled small mt-2 mb-0">
                        <li><span>Good</span><strong>{{ $vehicleSummary['good'] }}</strong></li>
                        <li><span>Needs Repair</span><strong>{{ $vehicleSummary['needs_repair'] }}</strong></li>
                        <li><span>Damaged</span><strong>{{ $vehicleSummary['damaged'] }}</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="flame-card flame-report-panel p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Inspections, Issues &amp; Maintenance</h2>
            <div class="small text-muted mb-3">{{ $from }} to {{ $to }}</div>
            <div class="row g-3 small">
                <div class="col-12 col-sm-4">
                    <div class="flame-report-group-title">Issues</div>
                    <div class="flame-report-metric-row"><span>Submitted</span><strong>{{ $issueSummary['submitted'] ?? 0 }}</strong></div>
                    <div class="flame-report-metric-row"><span>Approved</span><strong>{{ $issueSummary['approved'] ?? 0 }}</strong></div>
                    <div class="flame-report-metric-row"><span>Rejected</span><strong>{{ $issueSummary['rejected'] ?? 0 }}</strong></div>
                </div>
                <div class="col-12 col-sm-4">
                    <div class="flame-report-group-title">Inspections</div>
                    <div class="flame-report-metric-row"><span>Completed</span><strong>{{ $inspectionSummary['completed'] }}</strong></div>
                    <div class="flame-report-metric-row"><span>Overdue</span><strong class="text-danger">{{ $inspectionSummary['overdue'] }}</strong></div>
                    <div class="flame-report-metric-row"><span>Upcoming</span><strong>{{ $inspectionSummary['upcoming'] }}</strong></div>
                </div>
                <div class="col-12 col-sm-4">
                    <div class="flame-report-group-title">Maintenance</div>
                    <div class="flame-report-metric-row"><span>Pending/Sched</span><strong>{{ ($maintenanceSummary['pending'] ?? 0) + ($maintenanceSummary['scheduled'] ?? 0) }}</strong></div>
                    <div class="flame-report-metric-row"><span>In Progress</span><strong>{{ $maintenanceSummary['in_progress'] ?? 0 }}</strong></div>
                    <div class="flame-report-metric-row"><span>Completed</span><strong>{{ $maintenanceSummary['completed'] ?? 0 }}</strong></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="flame-card overflow-hidden">
    <div class="p-3 border-bottom fw-bold">Supply Consumption Summary ({{ $from }} to {{ $to }})</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Supply</th>
                    <th>Current Balance</th>
                    <th>Reorder Threshold</th>
                    <th>Stock In (Period)</th>
                    <th>Stock Out (Period)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supplyConsumption as $row)
                    <tr>
                        <td class="fw-semibold">{{ $row['supply']->name }}</td>
                        <td>{{ $row['supply']->current_balance }} {{ $row['supply']->unit }}</td>
                        <td class="text-muted small">{{ $row['supply']->reorder_threshold }} {{ $row['supply']->unit }}</td>
                        <td class="text-success fw-semibold">+{{ $row['stock_in'] }}</td>
                        <td class="text-danger fw-semibold">-{{ $row['stock_out'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No supplies recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
