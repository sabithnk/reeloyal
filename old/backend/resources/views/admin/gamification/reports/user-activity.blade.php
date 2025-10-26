@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">User Activity Report</h1>
        <div>
            <button type="button" class="btn btn-success" onclick="exportUserReport()">
                <i class="fas fa-file-excel"></i> Export Report
            </button>
        </div>
    </div>

    <!-- User Selection -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Select User</h6>
        </div>
        <div class="card-body">
            <form id="userReportForm" class="row g-3">
                <div class="col-md-6">
                    <select class="form-select" id="userId" name="user_id" required>
                        <option value="">Select a user...</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="date" 
                           class="form-control" 
                           id="dateRange" 
                           name="date_range" 
                           value="{{ request('date_range', now()->subMonth()->format('Y-m-d')) }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(isset($selectedUser))
    <!-- User Summary -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Points</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($userStats['total_points']) }}</div>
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
                                Badges Earned</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $userStats['badges_count'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-award fa-2x text-gray-300"></i>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $userStats['tasks_completed'] }}</div>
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
                                Lucky Draw Wins</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $userStats['lucky_draw_wins'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Timeline -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Activity Timeline</h6>
        </div>
        <div class="card-body">
            <div class="timeline">
                @foreach($userActivities as $activity)
                <div class="timeline-item">
                    <div class="timeline-marker"></div>
                    <div class="timeline-content">
                        <h3 class="timeline-title">{{ $activity->description }}</h3>
                        <p class="timeline-date">{{ $activity->created_at->format('M d, Y H:i') }}</p>
                        @if($activity->points)
                            <span class="badge bg-primary">+{{ $activity->points }} points</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Points Distribution -->
    <div class="row">
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Points Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="userPointsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Badges Earned -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Badges Earned</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($userBadges as $badge)
                        <div class="col-6 mb-3">
                            <div class="badge-card text-center">
                                <img src="{{ $badge->image_url }}" 
                                     alt="{{ $badge->name }}" 
                                     class="img-fluid mb-2" 
                                     style="max-width: 64px;">
                                <h6 class="mb-0">{{ $badge->name }}</h6>
                                <small class="text-muted">
                                    Earned {{ $badge->pivot->created_at->format('M d, Y') }}
                                </small>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Task Progress -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Task Progress</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="taskProgressTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($userTasks as $task)
                        <tr>
                            <td>{{ $task->name }}</td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" 
                                         role="progressbar" 
                                         style="width: {{ $task->pivot->progress }}%"
                                         aria-valuenow="{{ $task->pivot->progress }}" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                        {{ $task->pivot->progress }}%
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($task->pivot->completed)
                                    <span class="badge bg-success">Completed</span>
                                @else
                                    <span class="badge bg-warning">In Progress</span>
                                @endif
                            </td>
                            <td>{{ $task->pivot->updated_at->format('M d, Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

@push('styles')
<style>
.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline-item {
    position: relative;
    padding-left: 40px;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: 0;
    top: 0;
    width: 15px;
    height: 15px;
    border-radius: 50%;
    background: #4e73df;
    border: 3px solid #fff;
    box-shadow: 0 0 0 3px #4e73df;
}

.timeline-content {
    padding: 15px;
    background: #f8f9fc;
    border-radius: 4px;
}

.timeline-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
}

.timeline-date {
    color: #858796;
    font-size: 0.875rem;
    margin: 5px 0;
}

.badge-card {
    padding: 10px;
    background: #f8f9fc;
    border-radius: 4px;
    transition: transform 0.2s;
}

.badge-card:hover {
    transform: translateY(-5px);
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#taskProgressTable').DataTable({
        order: [[3, 'desc']],
        pageLength: 5
    });

    // Initialize Points Chart
    const pointsCtx = document.getElementById('userPointsChart').getContext('2d');
    const pointsChart = new Chart(pointsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($pointsChart['labels']) !!},
            datasets: [{
                label: 'Points Earned',
                data: {!! json_encode($pointsChart['data']) !!},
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
                            return number_format(value);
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
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += number_format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });
});

// Export User Report
function exportUserReport() {
    const userId = $('#userId').val();
    const dateRange = $('#dateRange').val();
    
    if (!userId) {
        alert('Please select a user first');
        return;
    }
    
    window.location.href = `/admin/gamification/reports/user-export?user_id=${userId}&date_range=${dateRange}`;
}

// Number Format Helper
function number_format(number) {
    return new Intl.NumberFormat().format(number);
}
</script>
@endpush
@endsection 