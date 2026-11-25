@extends('layouts.app')

@section('title', 'Schedule Inspection')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Schedule Inspection</h1>
            <a href="{{ route('inspections.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('inspections.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Asset Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="insp_eq" value="equipment" {{ old('asset_type', $preselectedType) === 'equipment' ? 'checked' : '' }}>
                            <label class="form-check-label" for="insp_eq">Equipment</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="insp_veh" value="vehicle" {{ old('asset_type', $preselectedType) === 'vehicle' ? 'checked' : '' }}>
                            <label class="form-check-label" for="insp_veh">Vehicle</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="insp_eq_wrap">
                    <label for="equipment_id" class="form-label">Equipment <span class="text-danger">*</span></label>
                    <select id="equipment_id" name="equipment_id" class="form-select">
                        <option value="">Choose equipment...</option>
                        @foreach($equipmentList as $eq)
                            <option value="{{ $eq->id }}" {{ (string) old('equipment_id', $preselectedType === 'equipment' ? $preselectedId : '') === (string) $eq->id ? 'selected' : '' }}>
                                {{ $eq->asset_code }} — {{ $eq->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3 d-none" id="insp_veh_wrap">
                    <label for="vehicle_id" class="form-label">Vehicle <span class="text-danger">*</span></label>
                    <select id="vehicle_id" name="vehicle_id" class="form-select">
                        <option value="">Choose vehicle...</option>
                        @foreach($vehicleList as $veh)
                            <option value="{{ $veh->id }}" {{ (string) old('vehicle_id', $preselectedType === 'vehicle' ? $preselectedId : '') === (string) $veh->id ? 'selected' : '' }}>
                                {{ $veh->unit_code }} — {{ $veh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="scheduled_date" class="form-label">Scheduled Date <span class="text-danger">*</span></label>
                    <input type="date" id="scheduled_date" name="scheduled_date" value="{{ old('scheduled_date', date('Y-m-d')) }}" class="form-control" required>
                </div>

                <div class="mb-4">
                    <label for="remarks" class="form-label">Notes / Scope (optional)</label>
                    <textarea id="remarks" name="remarks" rows="3" class="form-control">{{ old('remarks') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('inspections.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Schedule Inspection</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const eq = document.getElementById('insp_eq');
    const veh = document.getElementById('insp_veh');
    const eqWrap = document.getElementById('insp_eq_wrap');
    const vehWrap = document.getElementById('insp_veh_wrap');
    const sync = () => {
        eqWrap.classList.toggle('d-none', veh.checked);
        vehWrap.classList.toggle('d-none', !veh.checked);
    };
    eq.addEventListener('change', sync);
    veh.addEventListener('change', sync);
    sync();
});
</script>
@endsection
