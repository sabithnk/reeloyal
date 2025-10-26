@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Overview Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Members</h6>
                            <h3 class="mb-0">{{ $totalMembers }}</h3>
                            <small class="text-success">
                                <i class="fas fa-arrow-up"></i> {{ $memberGrowth }}% this month
                            </small>
                        </div>
                        <div class="icon-box bg-primary">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Active Events</h6>
                            <h3 class="mb-0">{{ $activeEvents }}</h3>
                            <small class="text-info">
                                {{ $upcomingEvents }} upcoming
                            </small>
                        </div>
                        <div class="icon-box bg-success">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Revenue</h6>
                            <h3 class="mb-0">${{ number_format($totalRevenue, 2) }}</h3>
                            <small class="text-success">
                                <i class="fas fa-arrow-up"></i> {{ $revenueGrowth }}% this month
                            </small>
                        </div>
                        <div class="icon-box bg-warning">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Engagement Rate</h6>
                            <h3 class="mb-0">{{ $engagementRate }}%</h3>
                            <small class="text-success">
                                <i class="fas fa-arrow-up"></i> {{ $engagementGrowth }}% this month
                            </small>
                        </div>
                        <div class="icon-box bg-info">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Member Growth Trend</h5>
                </div>
                <div class="card-body">
                    <canvas id="memberGrowthChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Member Demographics</h5>
                </div>
                <div class="card-body">
                    <canvas id="memberDemographicsChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Event and Revenue Charts -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Event Attendance</h5>
                </div>
                <div class="card-body">
                    <canvas id="eventAttendanceChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Revenue vs Expenses</h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueExpensesChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Top Performers -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Activity</h5>
                </div>
                <div class="card-body">
                    <div class="activity-feed">
                        @foreach($recentActivities as $activity)
                        <div class="activity-item">
                            <div class="activity-icon bg-{{ $activity->type_color }}">
                                <i class="fas fa-{{ $activity->type_icon }}"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">{{ $activity->title }}</div>
                                <div class="activity-text">{{ $activity->description }}</div>
                                <div class="activity-meta">
                                    <span class="text-muted">{{ $activity->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Performers</h5>
                </div>
                <div class="card-body">
                    <div class="top-performers">
                        @foreach($topPerformers as $performer)
                        <div class="performer-item">
                            <div class="performer-avatar">
                                <img src="{{ $performer->avatar }}" alt="{{ $performer->name }}">
                            </div>
                            <div class="performer-info">
                                <div class="performer-name">{{ $performer->name }}</div>
                                <div class="performer-role">{{ $performer->role }}</div>
                                <div class="performer-stats">
                                    <span class="badge bg-primary">{{ $performer->contribution_count }} contributions</span>
                                </div>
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

@push('styles')
<style>
.icon-box {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.activity-feed {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    padding: 1rem 0;
    border-bottom: 1px solid #eee;
}

.activity-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.activity-text {
    color: #666;
    font-size: 0.9rem;
}

.activity-meta {
    font-size: 0.8rem;
    margin-top: 0.25rem;
}

.top-performers {
    max-height: 400px;
    overflow-y: auto;
}

.performer-item {
    display: flex;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid #eee;
}

.performer-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    overflow: hidden;
    margin-right: 1rem;
}

.performer-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.performer-info {
    flex: 1;
}

.performer-name {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.performer-role {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0.25rem;
}

.performer-stats {
    font-size: 0.8rem;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Member Growth Chart
    new Chart(document.getElementById('memberGrowthChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($memberGrowthData->pluck('month')) !!},
            datasets: [{
                label: 'Total Members',
                data: {!! json_encode($memberGrowthData->pluck('count')) !!},
                borderColor: '#4e73df',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Member Demographics Chart
    new Chart(document.getElementById('memberDemographicsChart'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($memberDemographics->pluck('label')) !!},
            datasets: [{
                data: {!! json_encode($memberDemographics->pluck('value')) !!},
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Event Attendance Chart
    new Chart(document.getElementById('eventAttendanceChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($eventAttendance->pluck('event')) !!},
            datasets: [{
                label: 'Attendance',
                data: {!! json_encode($eventAttendance->pluck('count')) !!},
                backgroundColor: '#1cc88a'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Revenue vs Expenses Chart
    new Chart(document.getElementById('revenueExpensesChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($revenueExpenses->pluck('month')) !!},
            datasets: [{
                label: 'Revenue',
                data: {!! json_encode($revenueExpenses->pluck('revenue')) !!},
                borderColor: '#1cc88a',
                tension: 0.1
            }, {
                label: 'Expenses',
                data: {!! json_encode($revenueExpenses->pluck('expenses')) !!},
                borderColor: '#e74a3b',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
@endpush 