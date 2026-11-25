<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="unit_code" class="form-label">Unit Code <span class="text-danger">*</span></label>
        <input type="text" id="unit_code" name="unit_code" value="{{ old('unit_code', $vehicle?->unit_code) }}" class="form-control" required placeholder="e.g. ENG-01">
    </div>
    <div class="col-12 col-md-8">
        <label for="name" class="form-label">Vehicle Name <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $vehicle?->name) }}" class="form-control" required placeholder="e.g. Fire Truck Engine 1">
    </div>
    <div class="col-12 col-md-6">
        <label for="vehicle_type" class="form-label">Vehicle Type <span class="text-danger">*</span></label>
        <input type="text" id="vehicle_type" name="vehicle_type" value="{{ old('vehicle_type', $vehicle?->vehicle_type) }}" class="form-control" required placeholder="e.g. Pumper, Rescue Van, Ambulance">
    </div>
    <div class="col-12 col-md-6">
        <label for="plate_number" class="form-label">Plate Number</label>
        <input type="text" id="plate_number" name="plate_number" value="{{ old('plate_number', $vehicle?->plate_number) }}" class="form-control">
    </div>
    <div class="col-12 col-md-6">
        <label for="condition_status" class="form-label">Condition <span class="text-danger">*</span></label>
        <select id="condition_status" name="condition_status" class="form-select" required>
            @foreach(\App\Models\Vehicle::CONDITIONS as $key => $label)
                <option value="{{ $key }}" {{ old('condition_status', $vehicle?->condition_status ?? 'good') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-6">
        <label for="availability_status" class="form-label">Availability <span class="text-danger">*</span></label>
        <select id="availability_status" name="availability_status" class="form-select" required>
            @foreach(\App\Models\Vehicle::AVAILABILITIES as $key => $label)
                <option value="{{ $key }}" {{ old('availability_status', $vehicle?->availability_status ?? 'available') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-6">
        <label for="inspection_interval_days" class="form-label">Inspection Interval (days)</label>
        <input type="number" id="inspection_interval_days" name="inspection_interval_days" value="{{ old('inspection_interval_days', $vehicle?->inspection_interval_days) }}" class="form-control" min="1">
    </div>
    <div class="col-12 col-md-6">
        <label for="next_inspection_due" class="form-label">Next Inspection Due</label>
        <input type="date" id="next_inspection_due" name="next_inspection_due" value="{{ old('next_inspection_due', $vehicle?->next_inspection_due?->format('Y-m-d')) }}" class="form-control">
    </div>
    <div class="col-12">
        <label for="notes" class="form-label">Notes</label>
        <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $vehicle?->notes) }}</textarea>
    </div>
</div>
