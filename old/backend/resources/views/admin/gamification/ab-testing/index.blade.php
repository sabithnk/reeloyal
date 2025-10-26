@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">A/B Testing Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTestModal">
            <i class="fas fa-plus"></i> Create New Test
        </button>
    </div>

    <!-- Active Tests -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Active Tests</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="activeTestsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Feature</th>
                            <th>Variants</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeTests as $test)
                        <tr>
                            <td>{{ $test->name }}</td>
                            <td>{{ $test->feature }}</td>
                            <td>{{ $test->variants_count }}</td>
                            <td>{{ $test->start_date->format('M d, Y') }}</td>
                            <td>{{ $test->end_date->format('M d, Y') }}</td>
                            <td>
                                <span class="badge bg-{{ $test->status_color }}">
                                    {{ $test->status }}
                                </span>
                            </td>
                            <td>
                                <button type="button" 
                                        class="btn btn-info btn-sm" 
                                        onclick="viewTestResults({{ $test->id }})">
                                    <i class="fas fa-chart-bar"></i> Results
                                </button>
                                <button type="button" 
                                        class="btn btn-warning btn-sm" 
                                        onclick="editTest({{ $test->id }})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button type="button" 
                                        class="btn btn-danger btn-sm" 
                                        onclick="endTest({{ $test->id }})">
                                    <i class="fas fa-stop"></i> End
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Completed Tests -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Completed Tests</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="completedTestsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Feature</th>
                            <th>Winner</th>
                            <th>Improvement</th>
                            <th>Duration</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($completedTests as $test)
                        <tr>
                            <td>{{ $test->name }}</td>
                            <td>{{ $test->feature }}</td>
                            <td>{{ $test->winner_variant }}</td>
                            <td>
                                <span class="text-{{ $test->improvement >= 0 ? 'success' : 'danger' }}">
                                    {{ $test->improvement >= 0 ? '+' : '' }}{{ $test->improvement }}%
                                </span>
                            </td>
                            <td>{{ $test->duration }} days</td>
                            <td>
                                <button type="button" 
                                        class="btn btn-info btn-sm" 
                                        onclick="viewTestResults({{ $test->id }})">
                                    <i class="fas fa-chart-bar"></i> Results
                                </button>
                                <button type="button" 
                                        class="btn btn-success btn-sm" 
                                        onclick="applyWinner({{ $test->id }})">
                                    <i class="fas fa-check"></i> Apply
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Test Modal -->
<div class="modal fade" id="createTestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.gamification.ab-testing.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create New A/B Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="testName" class="form-label">Test Name</label>
                        <input type="text" 
                               class="form-control @error('name') is-invalid @enderror" 
                               id="testName" 
                               name="name" 
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="feature" class="form-label">Feature to Test</label>
                        <select class="form-select @error('feature') is-invalid @enderror" 
                                id="feature" 
                                name="feature" 
                                required>
                            <option value="">Select a feature...</option>
                            <option value="points_multiplier">Points Multiplier</option>
                            <option value="badge_design">Badge Design</option>
                            <option value="task_difficulty">Task Difficulty</option>
                            <option value="lucky_draw_odds">Lucky Draw Odds</option>
                        </select>
                        @error('feature')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Variants</label>
                        <div id="variantsContainer">
                            <div class="variant-item mb-2">
                                <div class="input-group">
                                    <input type="text" 
                                           class="form-control" 
                                           name="variants[]" 
                                           placeholder="Variant name" 
                                           required>
                                    <input type="number" 
                                           class="form-control" 
                                           name="variant_weights[]" 
                                           placeholder="Weight %" 
                                           min="0" 
                                           max="100" 
                                           required>
                                    <button type="button" 
                                            class="btn btn-outline-danger" 
                                            onclick="removeVariant(this)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="button" 
                                class="btn btn-outline-primary btn-sm mt-2" 
                                onclick="addVariant()">
                            <i class="fas fa-plus"></i> Add Variant
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="startDate" class="form-label">Start Date</label>
                                <input type="date" 
                                       class="form-control @error('start_date') is-invalid @enderror" 
                                       id="startDate" 
                                       name="start_date" 
                                       required>
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="endDate" class="form-label">End Date</label>
                                <input type="date" 
                                       class="form-control @error('end_date') is-invalid @enderror" 
                                       id="endDate" 
                                       name="end_date" 
                                       required>
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="successMetric" class="form-label">Success Metric</label>
                        <select class="form-select @error('success_metric') is-invalid @enderror" 
                                id="successMetric" 
                                name="success_metric" 
                                required>
                            <option value="">Select a metric...</option>
                            <option value="engagement">User Engagement</option>
                            <option value="retention">User Retention</option>
                            <option value="conversion">Conversion Rate</option>
                            <option value="revenue">Revenue</option>
                        </select>
                        @error('success_metric')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Test</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Test Results Modal -->
<div class="modal fade" id="testResultsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Test Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <canvas id="resultsChart"></canvas>
                    </div>
                    <div class="col-md-4">
                        <div class="results-summary">
                            <h6>Summary</h6>
                            <ul class="list-unstyled">
                                <li>Total Users: <span id="totalUsers">0</span></li>
                                <li>Confidence: <span id="confidence">0%</span></li>
                                <li>Winner: <span id="winner">-</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="table-responsive mt-4">
                    <table class="table table-bordered" id="resultsTable">
                        <thead>
                            <tr>
                                <th>Variant</th>
                                <th>Users</th>
                                <th>Success Rate</th>
                                <th>Improvement</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" onclick="exportResults()">
                    <i class="fas fa-download"></i> Export Results
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTables
    $('#activeTestsTable, #completedTestsTable').DataTable({
        order: [[4, 'desc']]
    });

    // Date validation
    $('#startDate, #endDate').change(function() {
        const startDate = new Date($('#startDate').val());
        const endDate = new Date($('#endDate').val());
        
        if (endDate <= startDate) {
            alert('End date must be after start date');
            $(this).val('');
        }
    });

    // Variant weight validation
    $('input[name="variant_weights[]"]').change(function() {
        validateVariantWeights();
    });
});

// Add variant field
function addVariant() {
    const container = $('#variantsContainer');
    const variantHtml = `
        <div class="variant-item mb-2">
            <div class="input-group">
                <input type="text" 
                       class="form-control" 
                       name="variants[]" 
                       placeholder="Variant name" 
                       required>
                <input type="number" 
                       class="form-control" 
                       name="variant_weights[]" 
                       placeholder="Weight %" 
                       min="0" 
                       max="100" 
                       required>
                <button type="button" 
                        class="btn btn-outline-danger" 
                        onclick="removeVariant(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    `;
    container.append(variantHtml);
}

// Remove variant field
function removeVariant(button) {
    $(button).closest('.variant-item').remove();
    validateVariantWeights();
}

// Validate variant weights
function validateVariantWeights() {
    const weights = $('input[name="variant_weights[]"]').map(function() {
        return parseInt($(this).val()) || 0;
    }).get();
    
    const total = weights.reduce((a, b) => a + b, 0);
    
    if (total !== 100) {
        alert('Variant weights must total 100%');
        return false;
    }
    
    return true;
}

// View test results
function viewTestResults(testId) {
    $.get(`/admin/gamification/ab-testing/${testId}/results`, function(data) {
        // Update modal content
        $('#totalUsers').text(data.total_users);
        $('#confidence').text(data.confidence + '%');
        $('#winner').text(data.winner || '-');
        
        // Update results table
        const tbody = $('#resultsTable tbody');
        tbody.empty();
        
        data.variants.forEach(variant => {
            tbody.append(`
                <tr>
                    <td>${variant.name}</td>
                    <td>${variant.users}</td>
                    <td>${variant.success_rate}%</td>
                    <td class="text-${variant.improvement >= 0 ? 'success' : 'danger'}">
                        ${variant.improvement >= 0 ? '+' : ''}${variant.improvement}%
                    </td>
                </tr>
            `);
        });
        
        // Update chart
        updateResultsChart(data);
        
        // Show modal
        $('#testResultsModal').modal('show');
    });
}

// Update results chart
function updateResultsChart(data) {
    const ctx = document.getElementById('resultsChart').getContext('2d');
    
    if (window.resultsChart) {
        window.resultsChart.destroy();
    }
    
    window.resultsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.variants.map(v => v.name),
            datasets: [{
                label: 'Success Rate',
                data: data.variants.map(v => v.success_rate),
                backgroundColor: '#4e73df',
                borderColor: '#4e73df',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Success Rate (%)'
                    }
                }
            }
        }
    });
}

// End test
function endTest(testId) {
    if (confirm('Are you sure you want to end this test? This action cannot be undone.')) {
        $.post(`/admin/gamification/ab-testing/${testId}/end`, {
            _token: '{{ csrf_token() }}'
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to end test: ' + response.message);
            }
        });
    }
}

// Apply winner
function applyWinner(testId) {
    if (confirm('Are you sure you want to apply the winning variant? This will update the feature for all users.')) {
        $.post(`/admin/gamification/ab-testing/${testId}/apply`, {
            _token: '{{ csrf_token() }}'
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to apply winner: ' + response.message);
            }
        });
    }
}

// Export results
function exportResults() {
    const testId = $('#testResultsModal').data('test-id');
    window.location.href = `/admin/gamification/ab-testing/${testId}/export`;
}
</script>
@endpush
@endsection 