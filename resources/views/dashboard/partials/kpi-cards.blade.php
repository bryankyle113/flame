<div class="row g-2 g-xl-3 mt-2 dashboard-kpi-grid">
    <div class="col-6 col-xl-3">
        <div class="flame-card dashboard-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
                <a href="{{ route('equipment.index') }}" class="flame-arrow-btn" aria-label="View equipment"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['equipment_total'] }}</div>
                <div class="fw-semibold small">Equipment</div>
                @if($user->isOfficer())
                    <div class="dashboard-kpi-note">Good {{ $stats['equipment_good'] }} &bull; Attention {{ $stats['equipment_attention'] }}</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card dashboard-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                <a href="{{ route('personnel.index') }}" class="flame-arrow-btn" aria-label="View personnel"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['personnel_total'] }}</div>
                <div class="fw-semibold small">Personnel</div>
                @if($user->isOfficer())
                    <div class="dashboard-kpi-note">Available / On duty: {{ $stats['personnel_available'] }}</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card dashboard-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon" aria-hidden="true"><i class="bi bi-truck"></i></span>
                <a href="{{ route('vehicles.index') }}" class="flame-arrow-btn" aria-label="View vehicles"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['vehicles_total'] }}</div>
                <div class="fw-semibold small">Vehicles</div>
                @if($user->isOfficer())
                    <div class="dashboard-kpi-note">Available: {{ $stats['vehicles_available'] }}</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="flame-card dashboard-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="flame-kpi-icon" aria-hidden="true"><i class="bi bi-layers"></i></span>
                <a href="{{ route('supplies.index') }}" class="flame-arrow-btn" aria-label="View supplies"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ $stats['supplies_total'] }}</div>
                <div class="fw-semibold small">Supplies</div>
                @if($user->isOfficer())
                    <div class="dashboard-kpi-note">Low stock: {{ $stats['supplies_low'] }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
