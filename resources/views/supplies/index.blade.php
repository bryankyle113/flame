@extends('layouts.app')

@section('title', 'Supplies & Inventory')

@section('content')
<div class="flame-page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-semibold mb-1">Supplies &amp; Inventory</h1>
        <p class="text-muted small mb-0">Consumable supplies, current stock balances, and reorder thresholds.</p>
    </div>
    <div class="flame-report-actions d-flex flex-wrap gap-2">
        <a href="{{ route('supplies.transactions') }}" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i>Stock Ledger
        </a>
        @if(auth()->user()->isOfficer())
            <a href="{{ route('supplies.create') }}" class="btn btn-flame">
                <i class="bi bi-plus-lg me-1"></i>Add Supply
            </a>
        @endif
    </div>
</div>

<form method="GET" action="{{ route('supplies.index') }}" class="flame-card flame-list-filters p-3 mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="q" class="form-label small text-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Supply name or category">
        </div>
        <div class="col-6 col-lg-2">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="low_stock" name="low_stock" value="1" {{ $lowOnly ? 'checked' : '' }}>
                <label class="form-check-label small" for="low_stock">Low stock only</label>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="archived" name="archived" value="1" {{ $showArchived ? 'checked' : '' }}>
                <label class="form-check-label small" for="archived">Archived</label>
            </div>
        </div>
        <div class="col-12 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
            @if($search !== '' || $lowOnly || $showArchived)
                <a href="{{ route('supplies.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="flame-card overflow-hidden">
    <div class="flame-table-meta border-bottom text-muted small">{{ $supplies->total() }} supply record(s) found</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle flame-data-table flame-data-table--supplies mb-0">
            <thead class="table-light">
                <tr>
                    <th>Supply Name</th>
                    <th>Category</th>
                    <th>Balance</th>
                    <th>Reorder Threshold</th>
                    <th>Status</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supplies as $supply)
                    <tr>
                        <td class="fw-semibold">
                            <a href="{{ route('supplies.show', $supply) }}" class="text-decoration-none text-dark">
                                {{ $supply->name }}
                            </a>
                        </td>
                        <td class="small text-muted">{{ $supply->category ?: '—' }}</td>
                        <td class="fw-semibold text-nowrap">{{ $supply->current_balance }} {{ $supply->unit }}</td>
                        <td class="small text-muted">{{ $supply->reorder_threshold }} {{ $supply->unit }}</td>
                        <td>
                            @if($supply->isLowStock())
                                <span class="badge bg-warning-subtle text-warning-emphasis">Low Stock</span>
                            @else
                                <span class="badge bg-success-subtle text-success">In Stock</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('supplies.show', $supply) }}" class="btn btn-sm btn-outline-secondary">Stock In/Out</a>
                            @if(auth()->user()->isOfficer())
                                <a href="{{ route('supplies.edit', $supply) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="{{ route('supplies.archive', $supply) }}" class="d-inline m-0" data-confirm="{{ $supply->is_archived ? 'Restore this supply?' : 'Archive this supply?' }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        {{ $supply->is_archived ? 'Restore' : 'Archive' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            @if($search !== '' || $lowOnly || $showArchived)
                                No supplies match your filter.
                            @else
                                No supplies recorded yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($supplies->hasPages())
        <div class="p-3 border-top">{{ $supplies->links() }}</div>
    @endif
</div>
@endsection
