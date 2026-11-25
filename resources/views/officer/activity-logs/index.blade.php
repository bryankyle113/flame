@extends('layouts.app')

@section('title', 'Activity History')

@section('content')
<div class="mb-3">
    <h1 class="h3 fw-bold mb-1">Activity History</h1>
    <p class="text-muted small mb-0">Audit trail of logins, record updates, reviews, inspections, and stock transactions.</p>
</div>

<form method="GET" action="{{ route('officer.activity-logs.index') }}" class="flame-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small text-muted mb-1">Search Action or Description</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="e.g. supply, issue_report, auth...">
        </div>
        <div class="col-6 col-md-3">
            <label for="from" class="form-label small text-muted mb-1">From Date</label>
            <input type="date" id="from" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div class="col-6 col-md-3">
            <label for="to" class="form-label small text-muted mb-1">To Date</label>
            <input type="date" id="to" name="to" value="{{ $to }}" class="form-control">
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($search !== '' || $from !== '' || $to !== '')
                <a href="{{ route('officer.activity-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-muted text-nowrap">{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                        <td class="small fw-semibold">{{ $log->user?->username ?? 'System' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $log->action }}</span></td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="small text-muted">{{ $log->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No activity records match your filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="p-3 border-top">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
