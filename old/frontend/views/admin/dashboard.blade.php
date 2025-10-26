@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Summary Cards Row 1 -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['total_members'] }}</h3>
                    <p>Total Members</p>
                    <small>Active: {{ $stats['active_members'] }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
                <a href="{{ route('admin.members.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>${{ number_format($stats['total_amount'], 2) }}</h3>
                    <p>Total Contributions</p>
                    <small>This Month: ${{ number_format($stats['monthly_contributions'], 2) }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <a href="{{ route('admin.contributions.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $stats['total_events'] }}</h3>
                    <p>Total Events</p>
                    <small>Upcoming: {{ $stats['upcoming_events'] }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-calendar"></i>
                </div>
                <a href="{{ route('admin.events.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $stats['total_committees'] }}</h3>
                    <p>Total Committees</p>
                    <small>Members: {{ $stats['total_committees_members'] }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-user-friends"></i>
                </div>
                <a href="{{ route('admin.committees.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Cards Row 2 -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>${{ number_format($stats['yearly_contributions'], 2) }}</h3>
                    <p>Yearly Contributions</p>
                    <small>Avg: ${{ number_format($stats['average_contribution'], 2) }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <a href="{{ route('admin.contributions.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3>{{ $stats['total_event_participants'] }}</h3>
                    <p>Event Participants</p>
                    <small>Avg: {{ number_format($eventStats['average_participants'], 1) }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <a href="{{ route('admin.events.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>${{ number_format($eventStats['total_budget'], 2) }}</h3>
                    <p>Total Event Budget</p>
                    <small>Events: {{ $eventStats['upcoming_events_count'] }} upcoming</small>
                </div>
                <div class="icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <a href="{{ route('admin.events.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['pending_contributions'] }}</h3>
                    <p>Pending Contributions</p>
                    <small>Total: {{ $stats['total_contributions'] }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
                <a href="{{ route('admin.contributions.index') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Contribution Trends</h3>
                </div>
                <div class="card-body">
                    <canvas id="contributionTrendsChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Contribution Types</h3>
                </div>
                <div class="card-body">
                    <canvas id="contributionTypesChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Charts Row -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Monthly Contribution Trends</h3>
                </div>
                <div class="card-body">
                    <canvas id="monthlyTrendsChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Member Growth</h3>
                </div>
                <div class="card-body">
                    <canvas id="memberGrowthChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chapter Stats and Top Contributors -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Statistics</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Chapter</th>
                                    <th>Members</th>
                                    <th>Total Contributions</th>
                                    <th>Avg. Contribution</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($chapterStats as $chapter)
                                <tr>
                                    <td>{{ $chapter->name }}</td>
                                    <td>{{ $chapter->members_count }}</td>
                                    <td>${{ number_format($chapter->members_sum_total_contributions, 2) }}</td>
                                    <td>${{ number_format($chapter->members_sum_total_contributions / max($chapter->members_count, 1), 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Top Contributors</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Total Contributions</th>
                                    <th>Last Contribution</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topContributors as $contributor)
                                <tr>
                                    <td>{{ $contributor->name }}</td>
                                    <td>${{ number_format($contributor->contributions_sum_amount, 2) }}</td>
                                    <td>{{ $contributor->contributions->max('created_at')?->format('M d, Y') ?? 'N/A' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Committee Metrics and Upcoming Events -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Committee Performance</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Committee</th>
                                    <th>Members</th>
                                    <th>Events</th>
                                    <th>Total Budget</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($committeeMetrics as $committee)
                                <tr>
                                    <td>{{ $committee->name }}</td>
                                    <td>{{ $committee->members_count }}</td>
                                    <td>{{ $committee->events_count }}</td>
                                    <td>${{ number_format($committee->events_sum_budget, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Upcoming Events</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Chapter</th>
                                    <th>Date</th>
                                    <th>Budget</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($upcomingEvents as $event)
                                <tr>
                                    <td>{{ $event->name }}</td>
                                    <td>{{ $event->chapter->name }}</td>
                                    <td>{{ $event->start_date->format('M d, Y') }}</td>
                                    <td>${{ number_format($event->budget, 2) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $event->status === 'active' ? 'success' : 'warning' }}">
                                            {{ ucfirst($event->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities and Notifications -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Activities</h3>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        @foreach($recentActivities as $activity)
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
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Notifications</h3>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        @foreach($recentNotifications as $notification)
                        <div class="time-label">
                            <span class="bg-info">{{ $notification->created_at->format('M d, Y') }}</span>
                        </div>
                        <div>
                            <i class="fas fa-{{ $notification->getIcon() }} bg-{{ $notification->getColor() }}"></i>
                            <div class="timeline-item">
                                <span class="time">
                                    <i class="fas fa-clock"></i> {{ $notification->created_at->format('h:i A') }}
                                </span>
                                <h3 class="timeline-header">{{ $notification->data['message'] ?? '' }}</h3>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    // Contribution Trends Chart
    const trendsCtx = document.getElementById('contributionTrendsChart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($contributionTrends->pluck('date')) !!},
            datasets: [{
                label: 'Total Amount',
                data: {!! json_encode($contributionTrends->pluck('total_amount')) !!},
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

    // Contribution Types Chart
    const typesCtx = document.getElementById('contributionTypesChart').getContext('2d');
    new Chart(typesCtx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($contributionTypes->pluck('contribution_type.name')) !!},
            datasets: [{
                data: {!! json_encode($contributionTypes->pluck('total_amount')) !!},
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

    // Monthly Trends Chart
    const monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($monthlyTrends->pluck('month')->map(function($month) { 
                return date('F', mktime(0, 0, 0, $month, 1)); 
            })) !!},
            datasets: [{
                label: 'Total Amount',
                data: {!! json_encode($monthlyTrends->pluck('total_amount')) !!},
                backgroundColor: 'rgb(54, 162, 235)'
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

    // Member Growth Chart
    const growthCtx = document.getElementById('memberGrowthChart').getContext('2d');
    new Chart(growthCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($memberGrowth->pluck('date')) !!},
            datasets: [{
                label: 'New Members',
                data: {!! json_encode($memberGrowth->pluck('count')) !!},
                borderColor: 'rgb(255, 99, 132)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});
</script>
@endpush 