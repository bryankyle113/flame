<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="asset_code" class="form-label">Asset Code <span class="text-danger">*</span></label>
        <input type="text" id="asset_code" name="asset_code" value="{{ old('asset_code', $equipment?->asset_code) }}" class="form-control" required placeholder="e.g. EQ-SCBA-01">
    </div>
    <div class="col-12 col-md-8">
        <label for="name" class="form-label">Equipment Name <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $equipment?->name) }}" class="form-control" required placeholder="e.g. SCBA Breathing Apparatus #1">
    </div>
    <div class="col-12 col-md-6">
        <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
        <input type="text" id="category" name="category" value="{{ old('category', $equipment?->category) }}" class="form-control" required placeholder="e.g. Breathing Apparatus, Hose, PPE">
    </div>
    <div class="col-12 col-md-6">
        <label for="serial_number" class="form-label">Serial Number</label>
        <input type="text" id="serial_number" name="serial_number" value="{{ old('serial_number', $equipment?->serial_number) }}" class="form-control">
    </div>
    <div class="col-12 col-md-6">
        <label for="condition_status" class="form-label">Condition <span class="text-danger">*</span></label>
        <select id="condition_status" name="condition_status" class="form-select" required>
            @foreach(\App\Models\Equipment::CONDITIONS as $key => $label)
                <option value="{{ $key }}" {{ old('condition_status', $equipment?->condition_status ?? 'good') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-6">
        <label for="availability_status" class="form-label">Availability <span class="text-danger">*</span></label>
        <select id="availability_status" name="availability_status" class="form-select" required>
            @foreach(\App\Models\Equipment::AVAILABILITIES as $key => $label)
                <option value="{{ $key }}" {{ old('availability_status', $equipment?->availability_status ?? 'available') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-6">
        <label for="inspection_interval_days" class="form-label">Inspection Interval (days)</label>
        <input type="number" id="inspection_interval_days" name="inspection_interval_days" value="{{ old('inspection_interval_days', $equipment?->inspection_interval_days) }}" class="form-control" min="1">
    </div>
    <div class="col-12 col-md-6">
        <label for="next_inspection_due" class="form-label">Next Inspection Due</label>
        <input type="date" id="next_inspection_due" name="next_inspection_due" value="{{ old('next_inspection_due', $equipment?->next_inspection_due?->format('Y-m-d')) }}" class="form-control">
    </div>
    <div class="col-12">
        <label for="notes" class="form-label">Notes</label>
        <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $equipment?->notes) }}</textarea>
    </div>
</div>
