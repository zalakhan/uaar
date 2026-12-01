@extends('layouts.app')

@section('page-title', $event->title)

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <p class="text-muted mb-1">{{ $event->event_number }}</p>
            <span class="badge text-bg-secondary">{{ $event->statusLabel() }}</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('update', $event)
                <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-outline-primary btn-sm">Edit details</a>
                <a href="{{ route('admin.events.form-builder.edit', $event) }}" class="btn btn-primary btn-sm">Form builder</a>
            @endcan
            @can('event-registrations.view-event', $event)
                <a href="{{ route('admin.events.registrations.index', $event) }}" class="btn btn-outline-secondary btn-sm">Registrations</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Event information</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Department</dt>
                        <dd class="col-sm-8">{{ $event->department?->name ?? '—' }}</dd>
                        <dt class="col-sm-4">Event date</dt>
                        <dd class="col-sm-8">{{ $event->event_date?->format('d M Y') ?? '—' }}</dd>
                        <dt class="col-sm-4">Deadline</dt>
                        <dd class="col-sm-8">{{ $event->registration_deadline?->format('d M Y H:i') ?? '—' }}</dd>
                        <dt class="col-sm-4">Venue</dt>
                        <dd class="col-sm-8">{{ $event->venue ?? '—' }}</dd>
                        <dt class="col-sm-4">Type</dt>
                        <dd class="col-sm-8">{{ $event->event_type ?? '—' }}</dd>
                    </dl>
                    @if ($event->description)
                        <hr>
                        <p class="mb-0">{!! nl2br(e($event->description)) !!}</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6">Public registration link</h2>
                    <p class="small text-muted">Share this URL with participants (no login required).</p>
                    <div class="input-group input-group-sm mb-3">
                        <input type="text" class="form-control" readonly value="{{ $event->publicRegistrationUrl() }}" id="public-url">
                        <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('public-url').value)">Copy</button>
                    </div>
                    @can('update', $event)
                        <div class="d-flex flex-column gap-2">
                            @if ($event->status !== App\Models\Event::STATUS_PUBLISHED)
                                <form method="POST" action="{{ route('admin.events.publish', $event) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm w-100">Publish event</button>
                                </form>
                            @endif
                            @if ($event->status === App\Models\Event::STATUS_PUBLISHED)
                                <form method="POST" action="{{ route('admin.events.close', $event) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm w-100">Close registration</button>
                                </form>
                            @endif
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6">Participant categories ({{ $event->participantCategories->count() }})</h2>
                    <ul class="mb-0">
                        @forelse ($event->participantCategories as $category)
                            <li>{{ $category->name }}</li>
                        @empty
                            <li class="text-muted">Not configured — use the form builder.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6">Form fields ({{ $event->formFields->count() }})</h2>
                    <p class="small text-muted mb-2">
                        Fees: {{ $event->fees_enabled ? 'Enabled' : 'Disabled' }}
                    </p>
                    <a href="{{ route('admin.events.form-preview', $event) }}" class="btn btn-sm btn-outline-primary" target="_blank">Live preview</a>
                </div>
            </div>
        </div>
    </div>

    @can('grantAccess', $event)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <h2 class="h5">Registration access</h2>
                <p class="text-muted small">
                    Super Admin sees all registrations. Other users only see this event after you assign them here
                    (access is <strong>not</strong> granted automatically by <code>dept_admin</code> role).
                </p>

                <form method="POST" action="{{ route('admin.events.registration-access.store', $event) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-8">
                        <select name="user_id" class="form-select" required>
                            <option value="">Select user...</option>
                            @foreach ($eligibleUsers as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->department?->name ?? 'No department' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">Grant access</button>
                    </div>
                </form>

                @if ($event->department_id && $eligibleUsers->isEmpty())
                    <p class="small text-warning">No users found in the organizing department. Assign users to that department first, or choose users from elsewhere by expanding eligibility in user management.</p>
                @endif

                <ul class="list-group list-group-flush">
                    @forelse ($event->registrationAccess as $access)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>{{ $access->user->name }} <span class="text-muted small">({{ $access->user->roles->pluck('name')->join(', ') }})</span></span>
                            <form method="POST" action="{{ route('admin.events.registration-access.destroy', [$event, $access]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </li>
                    @empty
                        <li class="list-group-item text-muted px-0">No users assigned yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endcan
@endsection
