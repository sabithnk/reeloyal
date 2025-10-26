@extends('layouts.admin')

@section('title', 'Member Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Member Details</h1>
        <div>
            <button type="button" class="btn btn-success" onclick="exportMemberData()">
                <i class="fas fa-file-export"></i> Export Data
            </button>
            <a href="{{ route('admin.members.edit', $member->id) }}" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Member
            </a>
            <a href="{{ route('admin.members.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Members
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Member Profile Card -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="{{ $member->profile_photo_url }}" alt="{{ $member->full_name }}" class="rounded-circle img-thumbnail mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                    <h4 class="mb-1">{{ $member->full_name }}</h4>
                    <p class="text-muted mb-3">{{ $member->email }}</p>
                    
                    <div class="d-flex justify-content-center gap-2 mb-3">
                        <span class="badge bg-{{ $member->status === 'active' ? 'success' : ($member->status === 'pending' ? 'warning' : 'danger') }}">
                            {{ ucfirst($member->status) }}
                        </span>
                        <span class="badge bg-{{ $member->membership_type === 'premium' ? 'warning' : ($member->membership_type === 'lifetime' ? 'success' : 'info') }}">
                            {{ ucfirst($member->membership_type) }}
                        </span>
                        @if($member->is_verified)
                            <span class="badge bg-success">Verified</span>
                        @endif
                    </div>

                    <div class="list-group list-group-flush text-start">
                        <div class="list-group-item">
                            <i class="fas fa-phone me-2"></i> {{ $member->phone ?? 'Not provided' }}
                        </div>
                        <div class="list-group-item">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            @if($member->address)
                                {{ $member->address }}, {{ $member->city }}, {{ $member->state }} {{ $member->postal_code }}
                            @else
                                Address not provided
                            @endif
                        </div>
                        <div class="list-group-item">
                            <i class="fas fa-calendar me-2"></i>
                            Member since {{ $member->membership_start_date->format('M d, Y') }}
                        </div>
                        @if($member->membership_end_date)
                            <div class="list-group-item">
                                <i class="fas fa-calendar-times me-2"></i>
                                Membership ends {{ $member->membership_end_date->format('M d, Y') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Stats</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h6 class="text-muted">Total Contributions</h6>
                            <h4>${{ number_format($member->total_contributions, 2) }}</h4>
                        </div>
                        <div class="col-6 mb-3">
                            <h6 class="text-muted">Contribution Count</h6>
                            <h4>{{ $member->contribution_count }}</h4>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Committees</h6>
                            <h4>{{ $member->committees->count() }}</h4>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Events</h6>
                            <h4>{{ $member->events->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contribution Trends -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Contribution Trends</h5>
                </div>
                <div class="card-body">
                    <canvas id="contributionTrendsChart" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- Member Details Tabs -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-tabs" id="memberTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="profile-tab" data-bs-toggle="tab" href="#profile" role="tab">
                                <i class="fas fa-user me-2"></i>Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="contributions-tab" data-bs-toggle="tab" href="#contributions" role="tab">
                                <i class="fas fa-dollar-sign me-2"></i>Contributions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="committees-tab" data-bs-toggle="tab" href="#committees" role="tab">
                                <i class="fas fa-users me-2"></i>Committees
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="events-tab" data-bs-toggle="tab" href="#events" role="tab">
                                <i class="fas fa-calendar-alt me-2"></i>Events
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="activity-tab" data-bs-toggle="tab" href="#activity" role="tab">
                                <i class="fas fa-history me-2"></i>Activity
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="calendar-tab" data-bs-toggle="tab" href="#calendar" role="tab">
                                <i class="fas fa-calendar me-2"></i>Calendar
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content mt-4" id="memberTabsContent">
                        <!-- Profile Tab -->
                        <div class="tab-pane fade show active" id="profile" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Personal Information</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Date of Birth</th>
                                            <td>{{ $member->date_of_birth?->format('M d, Y') ?? 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Gender</th>
                                            <td>{{ $member->gender ? ucfirst($member->gender) : 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Occupation</th>
                                            <td>{{ $member->occupation ?? 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Employer</th>
                                            <td>{{ $member->employer ?? 'Not provided' }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Membership Information</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Membership Type</th>
                                            <td>{{ ucfirst($member->membership_type) }}</td>
                                        </tr>
                                        <tr>
                                            <th>Start Date</th>
                                            <td>{{ $member->membership_start_date->format('M d, Y') }}</td>
                                        </tr>
                                        <tr>
                                            <th>End Date</th>
                                            <td>{{ $member->membership_end_date?->format('M d, Y') ?? 'Lifetime' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Verification Status</th>
                                            <td>
                                                @if($member->is_verified)
                                                    <span class="badge bg-success">Verified</span>
                                                @else
                                                    <span class="badge bg-warning">Unverified</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            @if($member->bio)
                                <div class="mt-4">
                                    <h6 class="text-muted mb-3">Bio</h6>
                                    <p>{{ $member->bio }}</p>
                                </div>
                            @endif

                            <!-- Contribution Distribution -->
                            <div class="mt-4">
                                <h6 class="text-muted mb-3">Contribution Distribution</h6>
                                <div class="row">
                                    <div class="col-md-8">
                                        <canvas id="contributionDistributionChart" height="200"></canvas>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Type</th>
                                                        <th>Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="contributionDistributionTable">
                                                    <!-- Will be populated by JavaScript -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contributions Tab -->
                        <div class="tab-pane fade" id="contributions" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h6 class="text-muted mb-0">Recent Contributions</h6>
                                <div>
                                    <button type="button" class="btn btn-sm btn-success" onclick="exportContributions()">
                                        <i class="fas fa-file-export"></i> Export
                                    </button>
                                    <a href="{{ route('admin.contributions.create', ['member_id' => $member->id]) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus"></i> Add Contribution
                                    </a>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($member->contributions()->latest()->take(10)->get() as $contribution)
                                            <tr>
                                                <td>{{ $contribution->created_at->format('M d, Y') }}</td>
                                                <td>{{ $contribution->contribution_type->name }}</td>
                                                <td>${{ number_format($contribution->amount, 2) }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $contribution->status === 'completed' ? 'success' : ($contribution->status === 'pending' ? 'warning' : 'danger') }}">
                                                        {{ ucfirst($contribution->status) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.contributions.show', $contribution->id) }}" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center">No contributions found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if($member->contributions->count() > 10)
                                <div class="text-center mt-3">
                                    <a href="{{ route('admin.contributions.index', ['member_id' => $member->id]) }}" class="btn btn-link">
                                        View All Contributions
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Committees Tab -->
                        <div class="tab-pane fade" id="committees" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Committee</th>
                                            <th>Role</th>
                                            <th>Joined Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($member->committees as $committee)
                                            <tr>
                                                <td>{{ $committee->name }}</td>
                                                <td>{{ $committee->pivot->role }}</td>
                                                <td>{{ $committee->pivot->joined_at->format('M d, Y') }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $committee->status === 'active' ? 'success' : 'danger' }}">
                                                        {{ ucfirst($committee->status) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.committees.show', $committee->id) }}" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center">Not a member of any committees</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Events Tab -->
                        <div class="tab-pane fade" id="events" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($member->events()->latest()->take(10)->get() as $event)
                                            <tr>
                                                <td>{{ $event->name }}</td>
                                                <td>{{ $event->start_date->format('M d, Y') }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $event->pivot->status === 'attended' ? 'success' : ($event->pivot->status === 'registered' ? 'info' : 'warning') }}">
                                                        {{ ucfirst($event->pivot->status) }}
                                                    </span>
                                                </td>
                                                <td>{{ $event->pivot->registered_at->format('M d, Y') }}</td>
                                                <td>
                                                    <a href="{{ route('admin.events.show', $event->id) }}" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center">No events found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if($member->events->count() > 10)
                                <div class="text-center mt-3">
                                    <a href="{{ route('admin.events.index', ['member_id' => $member->id]) }}" class="btn btn-link">
                                        View All Events
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Activity Tab -->
                        <div class="tab-pane fade" id="activity" role="tabpanel">
                            <div class="timeline">
                                @forelse($member->activityLogs()->latest()->take(20)->get() as $activity)
                                    <div class="time-label">
                                        <span class="bg-info">{{ $activity->created_at->format('M d, Y') }}</span>
                                    </div>
                                    <div>
                                        <i class="fas fa-{{ $activity->getIcon() }} bg-{{ $activity->getColor() }}"></i>
                                        <div class="timeline-item">
                                            <span class="time">
                                                <i class="fas fa-clock"></i> {{ $activity->created_at->format('h:i A') }}
                                            </span>
                                            <h3 class="timeline-header">{{ $activity->description }}</h3>
                                            @if($activity->properties)
                                                <div class="timeline-body">
                                                    <pre>{{ json_encode($activity->properties, JSON_PRETTY_PRINT) }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted">
                                        <i class="fas fa-history fa-3x mb-3"></i>
                                        <p>No activity found</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Calendar Tab -->
                        <div class="tab-pane fade" id="calendar" role="tabpanel">
                            <div class="row">
                                <div class="col-md-8">
                                    <div id="memberCalendar"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="card-title mb-0">Upcoming Events</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="list-group list-group-flush" id="upcomingEventsList">
                                                <!-- Will be populated by JavaScript -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">

<script>
$(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Contribution Trends Chart
    const trendsCtx = document.getElementById('contributionTrendsChart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($member->contributions()->selectRaw('DATE(created_at) as date, SUM(amount) as total')
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('date')) !!},
            datasets: [{
                label: 'Daily Contributions',
                data: {!! json_encode($member->contributions()->selectRaw('DATE(created_at) as date, SUM(amount) as total')
                    ->groupBy('date')
                    ->orderBy('date')
                    ->pluck('total')) !!},
                borderColor: 'rgb(75, 192, 192)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });

    // Contribution Distribution Chart
    const distributionCtx = document.getElementById('contributionDistributionChart').getContext('2d');
    const distributionData = {!! json_encode($member->contributions()
        ->selectRaw('contribution_type_id, SUM(amount) as total')
        ->groupBy('contribution_type_id')
        ->with('contribution_type')
        ->get()
        ->map(function($item) {
            return [
                'type' => $item->contribution_type->name,
                'amount' => $item->total
            ];
        })) !!};

    new Chart(distributionCtx, {
        type: 'doughnut',
        data: {
            labels: distributionData.map(item => item.type),
            datasets: [{
                data: distributionData.map(item => item.amount),
                backgroundColor: [
                    'rgb(255, 99, 132)',
                    'rgb(54, 162, 235)',
                    'rgb(255, 205, 86)',
                    'rgb(75, 192, 192)'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Update contribution distribution table
    const distributionTable = $('#contributionDistributionTable');
    distributionData.forEach(item => {
        distributionTable.append(`
            <tr>
                <td>${item.type}</td>
                <td>$${item.amount.toFixed(2)}</td>
            </tr>
        `);
    });

    // Initialize Calendar
    const calendarEl = document.getElementById('memberCalendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: {!! json_encode($member->events->map(function($event) {
            return [
                'title' => $event->name,
                'start' => $event->start_date,
                'end' => $event->end_date,
                'url' => route('admin.events.show', $event->id),
                'backgroundColor' => $event->pivot->status === 'attended' ? '#28a745' : 
                    ($event->pivot->status === 'registered' ? '#17a2b8' : '#ffc107')
            ];
        })) !!},
        eventClick: function(info) {
            window.location.href = info.event.url;
        }
    });
    calendar.render();

    // Update upcoming events list
    const upcomingEvents = {!! json_encode($member->events()
        ->where('start_date', '>', now())
        ->orderBy('start_date')
        ->take(5)
        ->get()) !!};

    const upcomingEventsList = $('#upcomingEventsList');
    upcomingEvents.forEach(event => {
        upcomingEventsList.append(`
            <a href="${route('admin.events.show', event.id)}" class="list-group-item list-group-item-action">
                <div class="d-flex w-100 justify-content-between">
                    <h6 class="mb-1">${event.name}</h6>
                    <small>${new Date(event.start_date).toLocaleDateString()}</small>
                </div>
                <small class="text-muted">${event.location}</small>
            </a>
        `);
    });
});

// Export member data
function exportMemberData() {
    window.location.href = "{{ route('admin.members.export', $member->id) }}";
}

// Export contributions
function exportContributions() {
    window.location.href = "{{ route('admin.contributions.export', ['member_id' => $member->id]) }}";
}
</script>
@endpush 