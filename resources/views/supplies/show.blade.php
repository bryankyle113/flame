@extends('layouts.app')

@section('title', $supply->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">{{ $supply->category ?: 'General Supply' }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $supply->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('supplies.index') }}" class="btn btn-outline-secondary btn-sm">Back to Supplies</a>
        @if(auth()->user()->isOfficer())
            <a href="{{ route('supplies.edit', $supply) }}" class="btn btn-outline-primary btn-sm">Edit Details</a>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-12 {{ auth()->user()->isOfficer() ? 'col-lg-7' : '' }}">
        <div class="flame-card p-4 mb-4">
            <div class="row g-3">
                <div class="col-6 col-md-4">
                    <div class="text-muted small">Current Balance</div>
                    <div class="fs-4 fw-bold">{{ $supply->current_balance }} {{ $supply->unit }}</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="text-muted small">Reorder Threshold</div>
                    <div class="fs-4 fw-bold text-muted">{{ $supply->reorder_threshold }} {{ $supply->unit }}</div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="text-muted small">Stock Status</div>
                    @if($supply->isLowStock())
                        <span class="badge bg-warning-subtle text-warning-emphasis fs-6">Low Stock</span>
                    @else
                        <span class="badge bg-success-subtle text-success fs-6">In Stock</span>
                    @endif
                </div>
                @if($supply->notes)
                    <div class="col-12 border-top pt-3">
                        <div class="text-muted small">Notes</div>
                        <div>{{ $supply->notes }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="flame-card overflow-hidden">
            <div class="p-3 border-bottom fw-bold">Transaction History</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Remarks</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="small text-muted">{{ $tx->transaction_date->format('M d, Y H:i') }}</td>
                                <td>
                                    @if($tx->transaction_type === \App\Models\SupplyTransaction::TYPE_IN)
                                        <span class="badge bg-success-subtle text-success">Stock In</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Stock Out</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">
                                    {{ $tx->transaction_type === \App\Models\SupplyTransaction::TYPE_IN ? '+' : '-' }}{{ $tx->quantity }} {{ $supply->unit }}
                                </td>
                                <td class="small">{{ $tx->reference_or_remarks ?: '—' }}</td>
                                <td class="small text-muted">{{ $tx->recorder?->displayName() ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No stock transactions recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-3 border-top">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="flame-card p-4">
                <h2 class="h6 fw-bold mb-3">Record Stock Transaction</h2>
                <form method="POST" action="{{ route('supplies.transactions.store', $supply) }}" data-confirm="Confirm this stock transaction? The inventory balance will change immediately.">
                    @csrf

                    <div class="mb-3">
                        <label for="transaction_type" class="form-label">Transaction Type <span class="text-danger">*</span></label>
                        <select id="transaction_type" name="transaction_type" class="form-select" required>
                            <option value="stock_in" {{ old('transaction_type') === 'stock_in' ? 'selected' : '' }}>Stock In (+)</option>
                            <option value="stock_out" {{ old('transaction_type') === 'stock_out' ? 'selected' : '' }}>Stock Out (-)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity ({{ $supply->unit }}) <span class="text-danger">*</span></label>
                        <input type="number" id="quantity" name="quantity" value="{{ old('quantity', 1) }}" class="form-control" min="1" required>
                    </div>

                    <div class="mb-3">
                        <label for="transaction_date" class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" id="transaction_date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="reference_or_remarks" class="form-label">Reference / Remarks</label>
                        <input type="text" id="reference_or_remarks" name="reference_or_remarks" value="{{ old('reference_or_remarks') }}" class="form-control" placeholder="e.g. Drill usage, Donation batch #4">
                    </div>

                    <button type="submit" class="btn btn-flame w-100">Record Transaction</button>
                </form>
            </div>
    </div>
</div>
@endsection
