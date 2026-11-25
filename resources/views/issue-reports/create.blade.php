@extends('layouts.app')

@section('title', 'Report an Issue')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Report an Equipment or Vehicle Issue</h1>
            <a href="{{ route('issue-reports.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-circle me-1"></i>
            FLAME reporting does not replace immediate verbal or established emergency communication for urgent safety concerns.
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('issue-reports.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Asset Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="type_equipment" value="equipment" {{ old('asset_type', $preselectedType) === 'equipment' ? 'checked' : '' }}>
                            <label class="form-check-label" for="type_equipment">Equipment</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="type_vehicle" value="vehicle" {{ old('asset_type', $preselectedType) === 'vehicle' ? 'checked' : '' }}>
                            <label class="form-check-label" for="type_vehicle">Vehicle</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="equipment_select_wrap">
                    <label for="equipment_id" class="form-label">Select Equipment <span class="text-danger">*</span></label>
                    <select id="equipment_id" name="equipment_id" class="form-select">
                        <option value="">Choose equipment...</option>
                        @foreach($equipmentList as $eq)
                            <option value="{{ $eq->id }}" {{ (string) old('equipment_id', $preselectedType === 'equipment' ? $preselectedId : '') === (string) $eq->id ? 'selected' : '' }}>
                                {{ $eq->asset_code }} — {{ $eq->name }} ({{ $eq->category }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3 d-none" id="vehicle_select_wrap">
                    <label for="vehicle_id" class="form-label">Select Vehicle <span class="text-danger">*</span></label>
                    <select id="vehicle_id" name="vehicle_id" class="form-select">
                        <option value="">Choose vehicle...</option>
                        @foreach($vehicleList as $veh)
                            <option value="{{ $veh->id }}" {{ (string) old('vehicle_id', $preselectedType === 'vehicle' ? $preselectedId : '') === (string) $veh->id ? 'selected' : '' }}>
                                {{ $veh->unit_code }} — {{ $veh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-8">
                        <label for="title" class="form-label">Issue Summary <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" class="form-control" required placeholder="e.g. Pressure gauge cracked / Valve leak">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="severity" class="form-label">Severity</label>
                        <select id="severity" name="severity" class="form-select">
                            <option value="">Not specified</option>
                            @foreach(\App\Models\IssueReport::SEVERITIES as $key => $label)
                                <option value="{{ $key }}" {{ old('severity') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Detailed Description <span class="text-danger">*</span></label>
                    <textarea id="description" name="description" rows="4" class="form-control" required placeholder="Describe what happened, where the issue is, and when it was noticed...">{{ old('description') }}</textarea>
                </div>

                <div class="mb-4">
                    <label for="photo" class="form-label">Photo Attachment (optional)</label>
                    <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG, or WEBP up to 4 MB.</div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('issue-reports.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Submit Issue Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const eqRadio = document.getElementById('type_equipment');
    const vehRadio = document.getElementById('type_vehicle');
    const eqWrap = document.getElementById('equipment_select_wrap');
    const vehWrap = document.getElementById('vehicle_select_wrap');

    function syncAssetPicker() {
        const isVeh = vehRadio.checked;
        eqWrap.classList.toggle('d-none', isVeh);
        vehWrap.classList.toggle('d-none', !isVeh);
    }

    eqRadio.addEventListener('change', syncAssetPicker);
    vehRadio.addEventListener('change', syncAssetPicker);
    syncAssetPicker();
});
</script>
@endsection
