@extends('layouts.app')

@section('title', 'New Maintenance Record')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">New Maintenance Record</h1>
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        @if($issueReport)
            <div class="alert alert-info small">
                Linked to Issue Report <strong>#{{ $issueReport->id }}</strong>: {{ $issueReport->title }} ({{ $issueReport->assetLabel() }})
            </div>
        @endif

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('maintenance.store') }}">
                @csrf
                @if($issueReport)
                    <input type="hidden" name="issue_report_id" value="{{ $issueReport->id }}">
                @endif

                @php
                    $defaultType = $issueReport ? ($issueReport->vehicle_id ? 'vehicle' : 'equipment') : old('asset_type', 'equipment');
                    $defaultEq = $issueReport?->equipment_id ?? old('equipment_id');
                    $defaultVeh = $issueReport?->vehicle_id ?? old('vehicle_id');
                @endphp

                <div class="mb-3">
                    <label class="form-label">Asset Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="m_eq" value="equipment" {{ $defaultType === 'equipment' ? 'checked' : '' }}>
                            <label class="form-check-label" for="m_eq">Equipment</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="asset_type" id="m_veh" value="vehicle" {{ $defaultType === 'vehicle' ? 'checked' : '' }}>
                            <label class="form-check-label" for="m_veh">Vehicle</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="m_eq_wrap">
                    <label for="equipment_id" class="form-label">Equipment <span class="text-danger">*</span></label>
                    <select id="equipment_id" name="equipment_id" class="form-select">
                        <option value="">Choose equipment...</option>
                        @foreach($equipmentList as $eq)
                            <option value="{{ $eq->id }}" {{ (string) $defaultEq === (string) $eq->id ? 'selected' : '' }}>
                                {{ $eq->asset_code }} — {{ $eq->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3 d-none" id="m_veh_wrap">
                    <label for="vehicle_id" class="form-label">Vehicle <span class="text-danger">*</span></label>
                    <select id="vehicle_id" name="vehicle_id" class="form-select">
                        <option value="">Choose vehicle...</option>
                        @foreach($vehicleList as $veh)
                            <option value="{{ $veh->id }}" {{ (string) $defaultVeh === (string) $veh->id ? 'selected' : '' }}>
                                {{ $veh->unit_code }} — {{ $veh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label for="maintenance_type" class="form-label">Maintenance Type <span class="text-danger">*</span></label>
                        <select id="maintenance_type" name="maintenance_type" class="form-select" required>
                            @foreach(\App\Models\MaintenanceRecord::TYPES as $key => $label)
                                <option value="{{ $key }}" {{ old('maintenance_type', $issueReport ? 'corrective' : 'preventive') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="status" class="form-label">Initial Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="scheduled" {{ old('status', 'scheduled') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="scheduled_date" class="form-label">Scheduled Date</label>
                        <input type="date" id="scheduled_date" name="scheduled_date" value="{{ old('scheduled_date', date('Y-m-d')) }}" class="form-control">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="work_details" class="form-label">Work Details <span class="text-danger">*</span></label>
                    <textarea id="work_details" name="work_details" rows="4" class="form-control" required placeholder="Describe planned or ongoing maintenance work...">{{ old('work_details', $issueReport ? 'Address issue: '.$issueReport->title : '') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Create Maintenance Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const eq = document.getElementById('m_eq');
    const veh = document.getElementById('m_veh');
    const eqWrap = document.getElementById('m_eq_wrap');
    const vehWrap = document.getElementById('m_veh_wrap');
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
