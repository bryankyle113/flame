@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Notifications</h1>
        <p class="text-muted small mb-0">Unread reminders: {{ $unreadCount }}. Reading a reminder does not resolve its source record.</p>
    </div>
    <div class="btn-group" role="group" aria-label="Notification filter">
        <a href="{{ route('notifications.index') }}" class="btn btn-sm {{ $filter === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn btn-sm {{ $filter === 'unread' ? 'btn-danger' : 'btn-outline-secondary' }}">Unread</a>
    </div>
</div>

<div class="d-flex flex-column gap-2">
    @forelse($notifications as $notification)
        <article class="flame-card p-3 notification-card {{ $notification->read_at ? '' : 'is-unread' }}">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h6 fw-semibold mb-0 text-break">{{ $notification->title }}</h2>
                        <span class="badge {{ $notification->resolved_at ? 'bg-secondary-subtle text-secondary' : 'bg-warning-subtle text-warning-emphasis' }}">
                            {{ $notification->resolved_at ? 'Resolved' : 'Open' }}
                        </span>
                        <span class="badge {{ $notification->read_at ? 'bg-light text-secondary' : 'bg-danger-subtle text-danger' }}">
                            {{ $notification->read_at ? 'Read' : 'Unread' }}
                        </span>
                    </div>
                    <p class="small text-muted mb-1 text-break">{{ $notification->message }}</p>
                    <time class="small text-muted" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->diffForHumans() }}
                    </time>
                    <a href="{{ $notification->action_url }}" class="d-inline-flex ms-sm-2 small fw-semibold text-danger text-decoration-none">
                        Open record <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
                @if(! $notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="m-0 flex-shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark as read</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="flame-card p-4 text-center text-muted">
            {{ $filter === 'unread' ? 'You have no unread notifications.' : 'No notifications yet.' }}
        </div>
    @endforelse
</div>

@if($notifications->hasPages())
    <div class="mt-3">{{ $notifications->links() }}</div>
@endif
@endsection
