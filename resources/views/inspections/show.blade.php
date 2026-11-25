@extends('layouts.app')

@section('title', 'Inspection #'.$inspection->id)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="text-muted small">Inspection #{{ $inspection->id }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $inspection->assetLabel() }}</h1>
    </div>
    <a href="{{ route('inspections.index') }}" class="btn btn-outline-secondary btn-sm">Back to Inspections</a>
</div>

<div class="row g-4">
    <div class="col-12 {{ ! $inspection->isCompleted() ? 'col-lg-7' : '' }}">
        <div class="flame-card p-4">
            <div class="row g-3">
                <div class="col-6">
                    <div class="text-muted small">Scheduled Date</div>
                    <div class="fw-semibold">{{ $inspection->scheduled_date->format('M d, Y') }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Inspection Date</div>
                    <div class="fw-semibold">{{ $inspection->inspection_date?->format('M d, Y') ?? 'Pending' }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Result</div>
                    <div class="fw-semibold">
                        @if($inspection->isCompleted())
                            {{ \App\Models\Inspection::RESULTS[$inspection->result] ?? $inspection->result }}
                        @elseif($inspection->isOverdue())
                            <span class="text-danger">Overdue</span>
                        @else
                            Scheduled
                        @endif
                    </div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Recorded By</div>
                    <div class="fw-semibold">{{ $inspection->recorder?->displayName() ?? '—' }}</div>
                </div>
                <div class="col-12">
                    <div class="text-muted small">Remarks</div>
                    <div>{{ $inspection->remarks ?: 'No remarks recorded.' }}</div>
                </div>
            </div>
        </div>
    </div>

    @if(! $inspection->isCompleted())
        <div class="col-12 col-lg-5">
            <div class="flame-card p-4">
                <h2 class="h6 fw-bold mb-3">Record Inspection Result</h2>
                <form method="POST" action="{{ route('inspections.record', $inspection) }}" data-confirm="Save this inspection result and update the asset's next due date?">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="inspection_date" class="form-label">Inspection Date <span class="text-danger">*</span></label>
                        <input type="date" id="inspection_date" name="inspection_date" value="{{ old('inspection_date', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="result" class="form-label">Result <span class="text-danger">*</span></label>
                        <select id="result" name="result" class="form-select" required>
                            @foreach(\App\Models\Inspection::RESULTS as $key => $label)
                                <option value="{{ $key }}" {{ old('result') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="next_due_date" class="form-label">Next Due Date (optional)</label>
                        <input type="date" id="next_due_date" name="next_due_date" value="{{ old('next_due_date') }}" class="form-control">
                        <div class="form-text">Leave blank to auto-calculate from the asset's inspection interval.</div>
                    </div>

                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea id="remarks" name="remarks" rows="3" class="form-control">{{ old('remarks', $inspection->remarks) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-flame w-100">Save Inspection Result</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
