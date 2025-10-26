@extends('layouts.admin')

@section('title', 'Tax Reports')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tax Reports</h3>
                    <div class="card-tools">
                        <div class="btn-group">
                            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                                Tax Year: {{ request('tax_year', date('Y')) }}
                            </button>
                            <div class="dropdown-menu">
                                @foreach($taxYears as $year)
                                <a class="dropdown-item {{ request('tax_year') == $year ? 'active' : '' }}" 
                                   href="{{ route('admin.tax-reports.index', ['tax_year' => $year]) }}">
                                    {{ $year }}
                                </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-info"><i class="fas fa-file-alt"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Reports</span>
                                    <span class="info-box-number">{{ $stats['total_reports'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-success"><i class="fas fa-dollar-sign"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Amount</span>
                                    <span class="info-box-number">${{ number_format($stats['total_amount'], 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-warning"><i class="fas fa-users"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Members</span>
                                    <span class="info-box-number">{{ $stats['total_members'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-danger"><i class="fas fa-chart-line"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Average per Member</span>
                                    <span class="info-box-number">${{ number_format($stats['average_per_member'], 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Monthly Trends</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="monthlyTrendsChart" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Contribution Type Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="typeDistributionChart" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Tax Reports</h3>
                                    <div class="card-tools">
                                        <button type="button" class="btn btn-primary" id="exportBtn">
                                            <i class="fas fa-download"></i> Export
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped" id="taxReportsTable">
                                            <thead>
                                                <tr>
                                                    <th>Member</th>
                                                    <th>Tax Year</th>
                                                    <th>Total Amount</th>
                                                    <th>Tax Deductible</th>
                                                    <th>Status</th>
                                                    <th>Generated</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                        </table>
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
<script>
$(function() {
    // Initialize DataTable
    const table = $('#taxReportsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.tax-reports.get-tax-reports") }}',
            data: function(d) {
                d.tax_year = '{{ request("tax_year", date("Y")) }}';
            }
        },
        columns: [
            { data: 'member.name', name: 'member.name' },
            { data: 'tax_year', name: 'tax_year' },
            { 
                data: 'total_amount',
                name: 'total_amount',
                render: function(data) {
                    return '$' + parseFloat(data).toFixed(2);
                }
            },
            { 
                data: 'tax_deductible_amount',
                name: 'tax_deductible_amount',
                render: function(data) {
                    return '$' + parseFloat(data).toFixed(2);
                }
            },
            { 
                data: 'status',
                name: 'status',
                render: function(data) {
                    const statusClasses = {
                        'draft': 'warning',
                        'generated': 'success',
                        'downloaded': 'info'
                    };
                    return `<span class="badge badge-${statusClasses[data]}">${data}</span>`;
                }
            },
            { 
                data: 'generated_at',
                name: 'generated_at',
                render: function(data) {
                    return moment(data).format('MMM D, YYYY h:mm A');
                }
            },
            {
                data: 'id',
                name: 'actions',
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return `
                        <div class="btn-group">
                            <a href="${row.download_url}" class="btn btn-sm btn-info" target="_blank">
                                <i class="fas fa-download"></i>
                            </a>
                            <a href="${row.show_url}" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    `;
                }
            }
        ],
        order: [[1, 'desc'], [0, 'asc']]
    });

    // Initialize Charts
    const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
    const typeDistributionCtx = document.getElementById('typeDistributionChart').getContext('2d');

    // Monthly Trends Chart
    new Chart(monthlyTrendsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($stats['monthly_trends']->pluck('month')) !!},
            datasets: [{
                label: 'Total Amount',
                data: {!! json_encode($stats['monthly_trends']->pluck('total_amount')) !!},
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

    // Type Distribution Chart
    new Chart(typeDistributionCtx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($stats['type_distribution']->pluck('type')) !!},
            datasets: [{
                data: {!! json_encode($stats['type_distribution']->pluck('total_amount')) !!},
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

    // Export Button
    $('#exportBtn').click(function() {
        window.location.href = '{{ route("admin.tax-reports.export-tax-year") }}?tax_year={{ request("tax_year", date("Y")) }}';
    });
});
</script>
@endpush 