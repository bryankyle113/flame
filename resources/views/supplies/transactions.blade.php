@extends('layouts.app')

@section('title', 'Supply Transaction Ledger')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Supply Transaction Ledger</h1>
        <p class="text-muted small mb-0">Traceable stock-in and stock-out history across all brigade supplies.</p>
    </div>
    <a href="{{ route('supplies.index') }}" class="btn btn-outline-secondary btn-sm">Back to Supplies</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="flame-card p-3">
            <div class="text-muted small">Total Stock In (Filtered)</div>
            <div class="fs-4 fw-bold text-success">{{ $totalIn > 0 ? '+'.$totalIn : 'No movement' }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="flame-card p-3">
            <div class="text-muted small">Total Stock Out (Filtered)</div>
            <div class="fs-4 fw-bold text-danger">{{ $totalOut > 0 ? '-'.$totalOut : 'No movement' }}</div>
        </div>
    </div>
</div>

<form method="GET" action="{{ route('supplies.transactions') }}" class="flame-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label for="type" class="form-label small text-muted mb-1">Type</label>
            <select id="type" name="type" class="form-select">
                <option value="">All types</option>
                @foreach(\App\Models\SupplyTransaction::TYPES as $key => $label)
                    <option value="{{ $key }}" {{ $type === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="from" class="form-label small text-muted mb-1">From Date</label>
            <input type="date" id="from" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div class="col-6 col-md-3">
            <label for="to" class="form-label small text-muted mb-1">To Date</label>
            <input type="date" id="to" name="to" value="{{ $to }}" class="form-control">
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($type !== '' || $from !== '' || $to !== '')
                <a href="{{ route('supplies.transactions') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Supply</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Remarks</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td class="small text-muted text-nowrap">{{ $tx->transaction_date->format('M d, Y') }}</td>
                        <td class="fw-semibold">
                            <a href="{{ route('supplies.show', $tx->supply_id) }}" class="text-decoration-none text-dark">
                                {{ $tx->supply?->name ?? '—' }}
                            </a>
                        </td>
                        <td>
                            @if($tx->transaction_type === \App\Models\SupplyTransaction::TYPE_IN)
                                <span class="badge bg-success-subtle text-success">Stock In</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Stock Out</span>
                            @endif
                        </td>
                        <td class="fw-semibold text-nowrap">{{ $tx->quantity }} {{ $tx->supply?->unit }}</td>
                        <td class="small">{{ $tx->reference_or_remarks ?: '—' }}</td>
                        <td class="small text-muted">{{ $tx->recorder?->displayName() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="p-3 border-top">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
