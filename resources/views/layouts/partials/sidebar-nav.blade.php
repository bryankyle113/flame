<div class="mb-3 px-2">
    <a href="{{ route('dashboard') }}" class="text-decoration-none d-flex align-items-center gap-2">
        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-danger text-white" style="width: 32px; height: 32px;">
            <i class="bi bi-fire"></i>
        </span>
        <span class="fw-bold fs-5 text-dark">FLAME</span>
    </a>
    <div class="text-muted mt-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">GAFFUD BRIGADE &bull; VOLUNTEER</div>
</div>

<nav class="d-flex flex-column gap-1 flex-grow-1">
    <div class="flame-nav-section-label px-2 pt-2 pb-1">Operations</div>
    <a href="{{ route('dashboard') }}" class="flame-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-house-door"></i>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('equipment.index') }}" class="flame-nav-link {{ request()->routeIs('equipment.*') ? 'active' : '' }}">
        <i class="bi bi-box-seam"></i>
        <span>Equipment</span>
    </a>
    <a href="{{ route('personnel.index') }}" class="flame-nav-link {{ request()->routeIs('personnel.*') ? 'active' : '' }}">
        <i class="bi bi-people"></i>
        <span>Personnel</span>
    </a>
    <a href="{{ route('vehicles.index') }}" class="flame-nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
        <i class="bi bi-truck"></i>
        <span>Vehicles</span>
    </a>
    <a href="{{ route('supplies.index') }}" class="flame-nav-link {{ request()->routeIs('supplies.*') ? 'active' : '' }}">
        <i class="bi bi-layers"></i>
        <span>Supplies</span>
    </a>
    <a href="{{ route('issue-reports.index') }}" class="flame-nav-link {{ request()->routeIs('issue-reports.*') ? 'active' : '' }}">
        <i class="bi bi-exclamation-triangle"></i>
        <span>{{ auth()->user()->isOfficer() ? 'Issue Reports' : 'My Submissions' }}</span>
    </a>
    <a href="{{ route('inspections.index') }}" class="flame-nav-link {{ request()->routeIs('inspections.*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-check"></i>
        <span>Inspections</span>
    </a>
    <a href="{{ route('maintenance.index') }}" class="flame-nav-link {{ request()->routeIs('maintenance.*') ? 'active' : '' }}">
        <i class="bi bi-wrench-adjustable"></i>
        <span>Maintenance</span>
    </a>

    @if(auth()->user()->isOfficer())
        <div class="flame-nav-section-label px-2 pt-3 pb-1">Administration</div>
        <a href="{{ route('officer.reports.index') }}" class="flame-nav-link {{ request()->routeIs('officer.reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Reports</span>
        </a>
        <a href="{{ route('officer.activity-logs.index') }}" class="flame-nav-link {{ request()->routeIs('officer.activity-logs.*') ? 'active' : '' }}">
            <i class="bi bi-journal-text"></i>
            <span>Activity History</span>
        </a>
        <a href="{{ route('officer.users.index') }}" class="flame-nav-link {{ request()->routeIs('officer.users.*') ? 'active' : '' }}">
            <i class="bi bi-person-gear"></i>
            <span>User Management</span>
        </a>
    @endif
</nav>

<div class="pt-3 border-top mt-3">
    <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="flame-nav-link w-100 border-0 bg-transparent text-start">
            <i class="bi bi-box-arrow-right"></i>
            <span>Sign out</span>
        </button>
    </form>
    <div class="px-2 mt-2 text-muted" style="font-size: 0.72rem;">
        FLAME v1.0<br>Station Management
    </div>
</div>
