@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">User Management</h1>
        <p class="text-muted small mb-0">Manage Officer and Personnel login accounts.</p>
    </div>
    <a href="{{ route('officer.users.create') }}" class="btn btn-flame">
        <i class="bi bi-person-plus me-1"></i>Create User
    </a>
</div>

<form method="GET" action="{{ route('officer.users.index') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label for="q" class="form-label small text-muted mb-1">Search</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control" placeholder="Username, email, or personnel name...">
            </div>
            <div class="col-12 col-md-3">
                <label for="status" class="form-label small text-muted mb-1">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                @if($search !== '' || $status !== '')
                    <a href="{{ route('officer.users.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Username</th>
                    <th>Personnel</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $account)
                    <tr>
                        <td class="fw-semibold">{{ $account->username }}</td>
                        <td>{{ $account->personnel?->full_name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $account->isOfficer() ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }}">
                                {{ $account->role->label ?? '—' }}
                            </span>
                        </td>
                        <td>
                            @if($account->isActive())
                                <span class="badge bg-success-subtle text-success">Active</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $account->last_login_at ? $account->last_login_at->format('M d, Y H:i') : 'Never' }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('officer.users.edit', $account) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            @if($search !== '' || $status !== '')
                                No user accounts match your filter criteria.
                            @else
                                No user accounts found.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="card-footer bg-white">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
