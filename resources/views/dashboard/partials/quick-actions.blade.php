<nav class="officer-dashboard-actions d-flex flex-wrap gap-2" aria-label="Quick actions">
    <a href="{{ route('issue-reports.create') }}" class="officer-dashboard-action">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Report Issue
    </a>
    <a href="{{ route($user->isOfficer() ? 'inspections.create' : 'inspections.index') }}" class="officer-dashboard-action">
        <i class="bi bi-clipboard-check" aria-hidden="true"></i>Schedule Inspection
    </a>
    <a href="{{ route($user->isOfficer() ? 'maintenance.create' : 'maintenance.index') }}" class="officer-dashboard-action">
        <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>New Maintenance
    </a>
    <a href="{{ route('supplies.transactions') }}" class="officer-dashboard-action">
        <i class="bi bi-clock-history" aria-hidden="true"></i>Stock Ledger
    </a>
</nav>
