@extends('layouts.app')

@section('title', 'Edit Supply')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Edit Supply: {{ $supply->name }}</h1>
            <a href="{{ route('supplies.index') }}" class="btn btn-outline-secondary btn-sm">Back to Resources</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('supplies.update', $supply) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label">Supply Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $supply->name) }}" class="form-control" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="category" class="form-label">Category</label>
                        <input type="text" id="category" name="category" value="{{ old('category', $supply->category) }}" class="form-control">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="unit" class="form-label">Unit <span class="text-danger">*</span></label>
                        <input type="text" id="unit" name="unit" value="{{ old('unit', $supply->unit) }}" class="form-control" required>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label">Current Balance</label>
                        <input type="text" class="form-control bg-light" value="{{ $supply->current_balance }} {{ $supply->unit }}" disabled>
                        <div class="form-text">Updated via stock transactions.</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <label for="reorder_threshold" class="form-label">Reorder Threshold <span class="text-danger">*</span></label>
                        <input type="number" id="reorder_threshold" name="reorder_threshold" value="{{ old('reorder_threshold', $supply->reorder_threshold) }}" class="form-control" min="0" required>
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $supply->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('supplies.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Update Supply</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
