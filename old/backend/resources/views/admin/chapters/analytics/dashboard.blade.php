@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <!-- Date Range Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('chapters.analytics.dashboard', $chapter) }}" method="GET" class="row align-items-end">
                        <div class="col-md-4">
                            <label for="start_date">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ request('start_date', now()->subDays(30)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="end_date">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ request('end_date', now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">Apply Filter</button>
                            <a href="{{ route('chapters.analytics.dashboard', $chapter) }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Performance Metrics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Member Growth -->
                        <div class="col-md-4">
                            <div class="stats-card">
                                <div class="stats-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="stats-value">{{ number_format($performanceMetrics['member_growth']['growth_rate'], 1) }}%</div>
                                <div class="stats-label">Member Growth Rate</div>
                                <div class="stats-details">
                                    <small>From {{ $performanceMetrics['member_growth']['start_count'] }} to {{ $performanceMetrics['member_growth']['end_count'] }} members</small>
                                </div>
                            </div>
                        </div>

                        <!-- Retention Rate -->
                        <div class="col-md-4">
                            <div class="stats-card">
                                <div class="stats-icon">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="stats-value">{{ number_format($performanceMetrics['retention_rate']['retention_rate'], 1) }}%</div>
                                <div class="stats-label">Member Retention Rate</div>
                                <div class="stats-details">
                                    <small>{{ $performanceMetrics['retention_rate']['active_members'] }} active out of {{ $performanceMetrics['retention_rate']['total_members'] }} members</small>
                                </div>
                            </div>
                        </div>

                        <!-- Event Attendance -->
                        <div class="col-md-4">
                            <div class="stats-card">
                                <div class="stats-icon">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="stats-value">{{ number_format($performanceMetrics['event_attendance']['average_attendance'], 1) }}</div>
                                <div class="stats-label">Average Event Attendance</div>
                                <div class="stats-details">
                                    <small>{{ $performanceMetrics['event_attendance']['total_attendance'] }} total attendance across {{ $performanceMetrics['event_attendance']['total_events'] }} events</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-time Activity -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Real-time Activity</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Active Members -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Active Members (Last 24 Hours)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="list-group">
                                        @forelse($activityData['active_members'] as $member)
                                        <div class="list-group-item">
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $member->user->avatar_url }}" class="rounded-circle mr-3" width="40" height="40">
                                                <div>
                                                    <h6 class="mb-0">{{ $member->user->name }}</h6>
                                                    <small class="text-muted">{{ $member->role }}</small>
                                                </div>
                                                <div class="ml-auto">
                                                    <span class="badge badge-success">Active</span>
                                                </div>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="text-center text-muted py-3">
                                            No active members in the last 24 hours
                                        </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Current Events -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Current Events</h5>
                                </div>
                                <div class="card-body">
                                    <div class="list-group">
                                        @forelse($activityData['current_events'] as $event)
                                        <div class="list-group-item">
                                            <h6 class="mb-1">{{ $event->title }}</h6>
                                            <p class="mb-1 text-muted">
                                                <i class="fas fa-clock"></i> {{ $event->start_time }} - {{ $event->end_time }}
                                            </p>
                                            <small>
                                                <i class="fas fa-users"></i> {{ $event->attendance_count }} attendees
                                            </small>
                                        </div>
                                        @empty
                                        <div class="text-center text-muted py-3">
                                            No current events
                                        </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Member Engagement -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Member Engagement</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Activity Frequency -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Activity Frequency</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="activityFrequencyChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Response Rates -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Response Rates</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="responseRatesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Analytics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Event Analytics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Attendance Rates -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Attendance Rates</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="attendanceRatesChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Event Types -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Event Types Distribution</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="eventTypesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Networking Analytics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Networking Analytics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Connection Analysis -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Connection Analysis</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="connectionAnalysisChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Activity Impact -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Activity Impact</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="activityImpactChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Document Analytics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Document Analytics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Usage Statistics -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Document Usage</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="documentUsageChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Content Effectiveness -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Content Effectiveness</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="contentEffectivenessChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Communication Analytics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Communication Analytics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Announcement Impact -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Announcement Impact</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="announcementImpactChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Analytics -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Chat Activity</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="chatActivityChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Options -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Export Reports</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('chapters.analytics.download', $chapter) }}" method="GET" class="row align-items-end">
                        <div class="col-md-4">
                            <label for="report_type">Report Type</label>
                            <select class="form-control" id="report_type" name="report_type" required>
                                <option value="performance">Performance Report</option>
                                <option value="members">Member Engagement Report</option>
                                <option value="events">Event Analytics Report</option>
                                <option value="networking">Networking Analytics Report</option>
                                <option value="documents">Document Analytics Report</option>
                                <option value="communication">Communication Analytics Report</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="format">Format</label>
                            <select class="form-control" id="format" name="format" required>
                                <option value="pdf">PDF</option>
                                <option value="excel">Excel</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-download"></i> Download Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Activity Frequency Chart
    new Chart(document.getElementById('activityFrequencyChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($engagementMetrics['activity_frequency']['dates']) !!},
            datasets: [{
                label: 'Daily Activities',
                data: {!! json_encode($engagementMetrics['activity_frequency']['counts']) !!},
                borderColor: '#007bff',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Response Rates Chart
    new Chart(document.getElementById('responseRatesChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($engagementMetrics['response_rates']['types']) !!},
            datasets: [{
                label: 'Response Rate',
                data: {!! json_encode($engagementMetrics['response_rates']['rates']) !!},
                backgroundColor: '#28a745'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Attendance Rates Chart
    new Chart(document.getElementById('attendanceRatesChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($eventAnalytics['attendance_rates']['dates']) !!},
            datasets: [{
                label: 'Attendance Rate',
                data: {!! json_encode($eventAnalytics['attendance_rates']['rates']) !!},
                borderColor: '#17a2b8',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Event Types Chart
    new Chart(document.getElementById('eventTypesChart'), {
        type: 'pie',
        data: {
            labels: {!! json_encode($eventAnalytics['event_types']['types']) !!},
            datasets: [{
                data: {!! json_encode($eventAnalytics['event_types']['counts']) !!},
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Connection Analysis Chart
    new Chart(document.getElementById('connectionAnalysisChart'), {
        type: 'radar',
        data: {
            labels: {!! json_encode($networkingAnalytics['connection_analysis']['categories']) !!},
            datasets: [{
                label: 'Connection Distribution',
                data: {!! json_encode($networkingAnalytics['connection_analysis']['values']) !!},
                backgroundColor: 'rgba(0, 123, 255, 0.2)',
                borderColor: '#007bff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Activity Impact Chart
    new Chart(document.getElementById('activityImpactChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($networkingAnalytics['activity_impact']['types']) !!},
            datasets: [{
                label: 'Impact Score',
                data: {!! json_encode($networkingAnalytics['activity_impact']['scores']) !!},
                backgroundColor: '#28a745'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Document Usage Chart
    new Chart(document.getElementById('documentUsageChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($documentAnalytics['usage_statistics']['dates']) !!},
            datasets: [{
                label: 'Views',
                data: {!! json_encode($documentAnalytics['usage_statistics']['views']) !!},
                borderColor: '#007bff',
                tension: 0.1
            }, {
                label: 'Downloads',
                data: {!! json_encode($documentAnalytics['usage_statistics']['downloads']) !!},
                borderColor: '#28a745',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Content Effectiveness Chart
    new Chart(document.getElementById('contentEffectivenessChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($documentAnalytics['content_effectiveness']['categories']) !!},
            datasets: [{
                label: 'Engagement Rate',
                data: {!! json_encode($documentAnalytics['content_effectiveness']['rates']) !!},
                backgroundColor: '#17a2b8'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Announcement Impact Chart
    new Chart(document.getElementById('announcementImpactChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($communicationAnalytics['announcement_impact']['dates']) !!},
            datasets: [{
                label: 'Reach',
                data: {!! json_encode($communicationAnalytics['announcement_impact']['reach']) !!},
                borderColor: '#007bff',
                tension: 0.1
            }, {
                label: 'Engagement',
                data: {!! json_encode($communicationAnalytics['announcement_impact']['engagement']) !!},
                borderColor: '#28a745',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Chat Activity Chart
    new Chart(document.getElementById('chatActivityChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($communicationAnalytics['chat_analytics']['dates']) !!},
            datasets: [{
                label: 'Messages',
                data: {!! json_encode($communicationAnalytics['chat_analytics']['messages']) !!},
                backgroundColor: '#17a2b8'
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