@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Gamification Analytics</h1>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-primary" onclick="exportReport('pdf')">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button type="button" class="btn btn-outline-success" onclick="exportReport('excel')">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form id="dateRangeForm" class="row g-3">
                <div class="col-md-4">
                    <label for="dateRange" class="form-label">Date Range</label>
                    <select class="form-select" id="dateRange" onchange="updateDateRange()">
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="last7days" selected>Last 7 Days</option>
                        <option value="last30days">Last 30 Days</option>
                        <option value="thisMonth">This Month</option>
                        <option value="lastMonth">Last Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="col-md-3 custom-date-range" style="display: none;">
                    <label for="startDate" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="startDate">
                </div>
                <div class="col-md-3 custom-date-range" style="display: none;">
                    <label for="endDate" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="endDate">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-primary w-100" onclick="loadAnalytics()">
                        <i class="fas fa-sync"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Points Awarded</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="totalPoints">0</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="activeUsers">0</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Tasks Completed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="tasksCompleted">0</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tasks fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Badges Earned</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="badgesEarned">0</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-award fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row">
        <!-- Points Distribution -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Points Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="pointsDistributionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Engagement -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">User Engagement</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie">
                        <canvas id="userEngagementChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Statistics -->
    <div class="row">
        <!-- Top Performers -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Top Performers</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="topPerformersTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Points</th>
                                    <th>Tasks</th>
                                    <th>Badges</th>
                                </tr>
                            </thead>
                            <tbody id="topPerformersBody">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                </div>
                <div class="card-body">
                    <div class="activity-timeline" id="recentActivity">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let pointsDistributionChart = null;
let userEngagementChart = null;

document.addEventListener('DOMContentLoaded', function() {
    loadAnalytics();
});

function updateDateRange() {
    const dateRange = document.getElementById('dateRange').value;
    const customDateRange = document.querySelectorAll('.custom-date-range');
    
    if (dateRange === 'custom') {
        customDateRange.forEach(el => el.style.display = 'block');
    } else {
        customDateRange.forEach(el => el.style.display = 'none');
    }
}

function loadAnalytics() {
    const dateRange = document.getElementById('dateRange').value;
    let startDate = '';
    let endDate = '';

    if (dateRange === 'custom') {
        startDate = document.getElementById('startDate').value;
        endDate = document.getElementById('endDate').value;
    }

    // Show loading state
    showLoading();

    // Fetch analytics data
    fetch(`/admin/gamification/reports/analytics?date_range=${dateRange}&start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.json())
        .then(data => {
            updateDashboard(data);
        })
        .catch(error => {
            console.error('Error loading analytics:', error);
            showError('Failed to load analytics data');
        })
        .finally(() => {
            hideLoading();
        });
}

function updateDashboard(data) {
    // Update summary cards
    document.getElementById('totalPoints').textContent = data.total_points.toLocaleString();
    document.getElementById('activeUsers').textContent = data.active_users.toLocaleString();
    document.getElementById('tasksCompleted').textContent = data.tasks_completed.toLocaleString();
    document.getElementById('badgesEarned').textContent = data.badges_earned.toLocaleString();

    // Update points distribution chart
    updatePointsDistributionChart(data.points_distribution);

    // Update user engagement chart
    updateUserEngagementChart(data.user_engagement);

    // Update top performers table
    updateTopPerformers(data.top_performers);

    // Update recent activity
    updateRecentActivity(data.recent_activity);
}

function updatePointsDistributionChart(data) {
    const ctx = document.getElementById('pointsDistributionChart').getContext('2d');
    
    if (pointsDistributionChart) {
        pointsDistributionChart.destroy();
    }

    pointsDistributionChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Points Awarded',
                data: data.values,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: '#4e73df',
                pointBorderColor: '#fff',
                pointHoverRadius: 5,
                pointHoverBackgroundColor: '#4e73df',
                pointHoverBorderColor: '#fff',
                pointHitRadius: 10,
                pointBorderWidth: 2,
                fill: true
            }]
        },
        options: {
            maintainAspectRatio: false,
            layout: {
                padding: {
                    left: 10,
                    right: 25,
                    top: 25,
                    bottom: 0
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    ticks: {
                        maxTicksLimit: 7
                    }
                },
                y: {
                    ticks: {
                        maxTicksLimit: 5,
                        padding: 10,
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    },
                    grid: {
                        color: "rgb(234, 236, 244)",
                        zeroLineColor: "rgb(234, 236, 244)",
                        drawBorder: false,
                        borderDash: [2],
                        zeroLineBorderDash: [2]
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyColor: "#858796",
                    titleMarginBottom: 10,
                    titleColor: '#6e707e',
                    titleFontSize: 14,
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 15,
                    yPadding: 15,
                    displayColors: false,
                    intersect: false,
                    mode: 'index',
                    caretPadding: 10,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

function updateUserEngagementChart(data) {
    const ctx = document.getElementById('userEngagementChart').getContext('2d');
    
    if (userEngagementChart) {
        userEngagementChart.destroy();
    }

    userEngagementChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.values,
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e'],
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#dda20a'],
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
}

function updateTopPerformers(data) {
    const tbody = document.getElementById('topPerformersBody');
    tbody.innerHTML = '';

    data.forEach(user => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <div class="d-flex align-items-center">
                    <img src="${user.avatar}" class="rounded-circle me-2" width="32" height="32">
                    <div>
                        <div class="fw-bold">${user.name}</div>
                        <div class="small text-muted">${user.email}</div>
                    </div>
                </div>
            </td>
            <td>${user.points.toLocaleString()}</td>
            <td>${user.tasks_completed}</td>
            <td>${user.badges_earned}</td>
        `;
        tbody.appendChild(row);
    });
}

function updateRecentActivity(data) {
    const container = document.getElementById('recentActivity');
    container.innerHTML = '';

    data.forEach(activity => {
        const item = document.createElement('div');
        item.className = 'activity-item d-flex mb-3';
        item.innerHTML = `
            <div class="activity-icon me-3">
                <i class="fas ${getActivityIcon(activity.type)} fa-2x text-${getActivityColor(activity.type)}"></i>
            </div>
            <div class="activity-content">
                <div class="fw-bold">${activity.title}</div>
                <div class="small text-muted">${activity.description}</div>
                <div class="small text-muted">${formatDate(activity.created_at)}</div>
            </div>
        `;
        container.appendChild(item);
    });
}

function getActivityIcon(type) {
    const icons = {
        'points': 'fa-star',
        'badge': 'fa-award',
        'task': 'fa-tasks',
        'referral': 'fa-user-plus',
        'lucky_draw': 'fa-gift'
    };
    return icons[type] || 'fa-info-circle';
}

function getActivityColor(type) {
    const colors = {
        'points': 'primary',
        'badge': 'success',
        'task': 'info',
        'referral': 'warning',
        'lucky_draw': 'danger'
    };
    return colors[type] || 'secondary';
}

function formatDate(date) {
    return new Date(date).toLocaleString();
}

function showLoading() {
    // Implement loading state
}

function hideLoading() {
    // Hide loading state
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: message
    });
}

function exportReport(format) {
    const dateRange = document.getElementById('dateRange').value;
    let startDate = '';
    let endDate = '';

    if (dateRange === 'custom') {
        startDate = document.getElementById('startDate').value;
        endDate = document.getElementById('endDate').value;
    }

    window.location.href = `/admin/gamification/reports/export?format=${format}&date_range=${dateRange}&start_date=${startDate}&end_date=${endDate}`;
}
</script>
@endpush
@endsection 