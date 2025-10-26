<!-- Contribution Statistics Widgets -->
<div class="row">
    <!-- Total Contributions -->
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-3">Total Contributions</h6>
                        <h2 class="mb-0">${{ number_format($contributionStats['total_amount'], 2) }}</h2>
                        <p class="text-muted mb-0">
                            {{ $contributionStats['total_contributions'] }} contributions
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <div class="avatar-sm">
                            <span class="avatar-title bg-primary rounded-circle">
                                <i class="fas fa-dollar-sign"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Contributions -->
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-3">Pending Contributions</h6>
                        <h2 class="mb-0">{{ $contributionStats['pending_contributions'] }}</h2>
                        <p class="text-muted mb-0">
                            ${{ number_format($contributionStats['pending_amount'], 2) }} total
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <div class="avatar-sm">
                            <span class="avatar-title bg-warning rounded-circle">
                                <i class="fas fa-clock"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Completed Contributions -->
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-3">Completed Contributions</h6>
                        <h2 class="mb-0">{{ $contributionStats['completed_contributions'] }}</h2>
                        <p class="text-muted mb-0">
                            ${{ number_format($contributionStats['completed_amount'], 2) }} total
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <div class="avatar-sm">
                            <span class="avatar-title bg-success rounded-circle">
                                <i class="fas fa-check"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Failed Contributions -->
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-3">Failed Contributions</h6>
                        <h2 class="mb-0">{{ $contributionStats['failed_contributions'] }}</h2>
                        <p class="text-muted mb-0">
                            ${{ number_format($contributionStats['failed_amount'], 2) }} total
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <div class="avatar-sm">
                            <span class="avatar-title bg-danger rounded-circle">
                                <i class="fas fa-times"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Contribution Charts -->
<div class="row">
    <!-- Monthly Trends -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Monthly Contribution Trends</h4>
                <canvas id="contributionTrendsChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Type Distribution -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Contribution Type Distribution</h4>
                <canvas id="contributionTypeChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Contributions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Recent Contributions</h4>
                <div class="table-responsive">
                    <table class="table table-centered table-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentContributions as $contribution)
                            <tr>
                                <td>{{ $contribution->member_name }}</td>
                                <td>{{ $contribution->type_label }}</td>
                                <td>${{ number_format($contribution->amount, 2) }}</td>
                                <td>
                                    <span class="badge bg-{{ $contribution->status_color }}">
                                        {{ $contribution->status_label }}
                                    </span>
                                </td>
                                <td>{{ $contribution->formatted_payment_date }}</td>
                                <td>
                                    <a href="{{ route('admin.contributions.show', $contribution->id) }}" 
                                       class="btn btn-sm btn-primary">
                                        View
                                    </a>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Trends Chart
    var trendsCtx = document.getElementById('contributionTrendsChart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($contributionStats['monthly_trends']->pluck('month')) !!},
            datasets: [{
                label: 'Total Amount',
                data: {!! json_encode($contributionStats['monthly_trends']->pluck('total_amount')) !!},
                borderColor: '#4CAF50',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Type Distribution Chart
    var typeCtx = document.getElementById('contributionTypeChart').getContext('2d');
    new Chart(typeCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($contributionStats['by_type']->pluck('type')) !!},
            datasets: [{
                data: {!! json_encode($contributionStats['by_type']->pluck('total_amount')) !!},
                backgroundColor: [
                    '#4CAF50',
                    '#2196F3',
                    '#FFC107',
                    '#9C27B0'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>
@endpush 