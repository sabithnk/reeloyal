@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Comparative Analytics</h1>
        <div>
            <button type="button" class="btn btn-success" onclick="exportComparativeReport()">
                <i class="fas fa-file-excel"></i> Export Report
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Report Filters</h6>
        </div>
        <div class="card-body">
            <form id="comparativeForm" class="row g-3">
                <div class="col-md-4">
                    <label for="metric" class="form-label">Metric</label>
                    <select class="form-select" id="metric" name="metric" required>
                        <option value="points" {{ request('metric') == 'points' ? 'selected' : '' }}>Points Earned</option>
                        <option value="badges" {{ request('metric') == 'badges' ? 'selected' : '' }}>Badges Earned</option>
                        <option value="tasks" {{ request('metric') == 'tasks' ? 'selected' : '' }}>Tasks Completed</option>
                        <option value="lucky_draws" {{ request('metric') == 'lucky_draws' ? 'selected' : '' }}>Lucky Draw Wins</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <select class="form-select" id="dateRange" name="date_range" required>
                        <option value="week" {{ request('date_range') == 'week' ? 'selected' : '' }}>Last Week</option>
                        <option value="month" {{ request('date_range') == 'month' ? 'selected' : '' }}>Last Month</option>
                        <option value="quarter" {{ request('date_range') == 'quarter' ? 'selected' : '' }}>Last Quarter</option>
                        <option value="year" {{ request('date_range') == 'year' ? 'selected' : '' }}>Last Year</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="userGroup" class="form-label">User Group</label>
                    <select class="form-select" id="userGroup" name="user_group">
                        <option value="">All Users</option>
                        <option value="active" {{ request('user_group') == 'active' ? 'selected' : '' }}>Active Users</option>
                        <option value="new" {{ request('user_group') == 'new' ? 'selected' : '' }}>New Users</option>
                        <option value="vip" {{ request('user_group') == 'vip' ? 'selected' : '' }}>VIP Users</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Comparative Charts -->
    <div class="row">
        <!-- Top Performers -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Top Performers</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="topPerformersChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Distribution -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Performance Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2">
                        <canvas id="distributionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Comparison -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Detailed Comparison</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="comparisonTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Total Points</th>
                            <th>Badges Earned</th>
                            <th>Tasks Completed</th>
                            <th>Lucky Draw Wins</th>
                            <th>Engagement Score</th>
                            <th>Rank</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($comparisonData as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ number_format($user->total_points) }}</td>
                            <td>{{ $user->badges_count }}</td>
                            <td>{{ $user->tasks_completed }}</td>
                            <td>{{ $user->lucky_draw_wins }}</td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar bg-success" 
                                         role="progressbar" 
                                         style="width: {{ $user->engagement_score }}%"
                                         aria-valuenow="{{ $user->engagement_score }}" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                        {{ $user->engagement_score }}%
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $user->rank <= 3 ? 'primary' : 'secondary' }}">
                                    #{{ $user->rank }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Insights -->
    <div class="row">
        <div class="col-xl-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Key Insights</h6>
                </div>
                <div class="card-body">
                    <div class="insights-list">
                        @foreach($insights as $insight)
                        <div class="insight-item mb-3">
                            <h6 class="mb-1">{{ $insight->title }}</h6>
                            <p class="mb-0 text-muted">{{ $insight->description }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recommendations</h6>
                </div>
                <div class="card-body">
                    <div class="recommendations-list">
                        @foreach($recommendations as $recommendation)
                        <div class="recommendation-item mb-3">
                            <h6 class="mb-1">{{ $recommendation->title }}</h6>
                            <p class="mb-0 text-muted">{{ $recommendation->description }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#comparisonTable').DataTable({
        order: [[5, 'desc']],
        pageLength: 10
    });

    // Initialize Top Performers Chart
    const performersCtx = document.getElementById('topPerformersChart').getContext('2d');
    const performersChart = new Chart(performersCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($topPerformers['labels']) !!},
            datasets: [{
                label: '{{ ucfirst(request('metric', 'points')) }}',
                data: {!! json_encode($topPerformers['data']) !!},
                backgroundColor: '#4e73df',
                borderColor: '#4e73df',
                borderWidth: 1
            }]
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return number_format(value);
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    // Initialize Distribution Chart
    const distributionCtx = document.getElementById('distributionChart').getContext('2d');
    const distributionChart = new Chart(distributionCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($distribution['labels']) !!},
            datasets: [{
                data: {!! json_encode($distribution['data']) !!},
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'
                ],
                hoverBackgroundColor: [
                    '#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617'
                ],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            cutout: '80%'
        }
    });
});

// Export Comparative Report
function exportComparativeReport() {
    const form = document.getElementById('comparativeForm');
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    window.location.href = `/admin/gamification/reports/comparative-export?${params.toString()}`;
}

// Number Format Helper
function number_format(number) {
    return new Intl.NumberFormat().format(number);
}
</script>
@endpush
@endsection 