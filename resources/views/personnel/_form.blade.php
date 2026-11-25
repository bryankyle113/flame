<div class="row g-3">
    <div class="col-12 col-md-8">
        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $person?->full_name) }}" class="form-control" required>
    </div>
    <div class="col-12 col-md-4">
        <label for="badge_number" class="form-label">Badge Number</label>
        <input type="text" id="badge_number" name="badge_number" value="{{ old('badge_number', $person?->badge_number) }}" class="form-control" placeholder="e.g. GFR-010">
    </div>
    <div class="col-12 col-md-4">
        <label for="rank_or_position" class="form-label">Rank / Position</label>
        <input type="text" id="rank_or_position" name="rank_or_position" value="{{ old('rank_or_position', $person?->rank_or_position) }}" class="form-control">
    </div>
    <div class="col-12 col-md-4">
        <label for="contact_number" class="form-label">Contact Number</label>
        <input type="text" id="contact_number" name="contact_number" value="{{ old('contact_number', $person?->contact_number) }}" class="form-control">
    </div>
    <div class="col-12 col-md-4">
        <label for="availability_status" class="form-label">Availability <span class="text-danger">*</span></label>
        <select id="availability_status" name="availability_status" class="form-select" required>
            @foreach(\App\Models\Personnel::AVAILABILITIES as $key => $label)
                <option value="{{ $key }}" {{ old('availability_status', $person?->availability_status ?? 'available') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label for="notes" class="form-label">Notes</label>
        <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $person?->notes) }}</textarea>
    </div>
</div>
