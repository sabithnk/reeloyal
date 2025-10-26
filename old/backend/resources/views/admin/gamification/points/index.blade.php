@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Gamification Points</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createRuleModal">
                            <i class="fas fa-plus"></i> Create Rule
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ number_format($totalPoints) }}</h3>
                                    <p>Total Points Awarded</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ number_format($activeUsers) }}</h3>
                                    <p>Active Users</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ number_format($averagePoints) }}</h3>
                                    <p>Avg. Points per User</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ number_format($totalRules) }}</h3>
                                    <p>Active Rules</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-list"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Points Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="pointsDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Top Earners</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Points</th>
                                                    <th>Rank</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($topEarners as $earner)
                                                <tr>
                                                    <td>{{ $earner->user->name }}</td>
                                                    <td>{{ number_format($earner->total_points) }}</td>
                                                    <td>{{ $loop->iteration }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Points Rules</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="rulesTable">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Points</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rules as $rule)
                                    <tr>
                                        <td>{{ $rule->action }}</td>
                                        <td>{{ number_format($rule->points) }}</td>
                                        <td>{{ ucfirst($rule->type) }}</td>
                                        <td>
                                            <span class="badge badge-{{ $rule->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($rule->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $rule->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewRule({{ $rule->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editRule({{ $rule->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteRule({{ $rule->id }})">
                                                <i class="fas fa-trash"></i>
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
        </div>
    </div>
</div>

<!-- Create Rule Modal -->
<div class="modal fade" id="createRuleModal" tabindex="-1" role="dialog" aria-labelledby="createRuleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createRuleModalLabel">Create Points Rule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createRuleForm" action="{{ route('admin.gamification.points.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="action">Action</label>
                        <input type="text" class="form-control" id="action" name="action" required>
                        <small class="form-text text-muted">The action that triggers points (e.g., "purchase", "review", "referral")</small>
                    </div>
                    <div class="form-group">
                        <label for="points">Points</label>
                        <input type="number" class="form-control" id="points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select class="form-control" id="type" name="type" required>
                            <option value="fixed">Fixed</option>
                            <option value="percentage">Percentage</option>
                            <option value="multiplier">Multiplier</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="conditions">Conditions (JSON)</label>
                        <textarea class="form-control" id="conditions" name="conditions" rows="3"></textarea>
                        <small class="form-text text-muted">Optional conditions for earning points</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Rule Modal -->
<div class="modal fade" id="viewRuleModal" tabindex="-1" role="dialog" aria-labelledby="viewRuleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRuleModalLabel">Rule Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr>
                        <th>Action</th>
                        <td id="view-action"></td>
                    </tr>
                    <tr>
                        <th>Points</th>
                        <td id="view-points"></td>
                    </tr>
                    <tr>
                        <th>Type</th>
                        <td id="view-type"></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td id="view-status"></td>
                    </tr>
                    <tr>
                        <th>Description</th>
                        <td id="view-description"></td>
                    </tr>
                    <tr>
                        <th>Conditions</th>
                        <td id="view-conditions"></td>
                    </tr>
                    <tr>
                        <th>Created At</th>
                        <td id="view-created-at"></td>
                    </tr>
                </table>
                <div class="mt-4">
                    <h6>Statistics</h6>
                    <table class="table table-bordered">
                        <tr>
                            <th>Total Times Triggered</th>
                            <td id="view-total-triggered"></td>
                        </tr>
                        <tr>
                            <th>Total Points Awarded</th>
                            <td id="view-total-awarded"></td>
                        </tr>
                        <tr>
                            <th>Last Triggered</th>
                            <td id="view-last-triggered"></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Rule Modal -->
<div class="modal fade" id="editRuleModal" tabindex="-1" role="dialog" aria-labelledby="editRuleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editRuleModalLabel">Edit Points Rule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editRuleForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-action">Action</label>
                        <input type="text" class="form-control" id="edit-action" name="action" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-points">Points</label>
                        <input type="number" class="form-control" id="edit-points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-type">Type</label>
                        <select class="form-control" id="edit-type" name="type" required>
                            <option value="fixed">Fixed</option>
                            <option value="percentage">Percentage</option>
                            <option value="multiplier">Multiplier</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-description">Description</label>
                        <textarea class="form-control" id="edit-description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-conditions">Conditions (JSON)</label>
                        <textarea class="form-control" id="edit-conditions" name="conditions" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-status">Status</label>
                        <select class="form-control" id="edit-status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Rule Modal -->
<div class="modal fade" id="deleteRuleModal" tabindex="-1" role="dialog" aria-labelledby="deleteRuleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteRuleModalLabel">Delete Rule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this rule? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteRuleForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    $('#rulesTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": true,
    });

    // Initialize points distribution chart
    const ctx = document.getElementById('pointsDistributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($distributionLabels) !!},
            datasets: [{
                label: 'Points Distribution',
                data: {!! json_encode($distributionData) !!},
                backgroundColor: 'rgba(54, 162, 235, 0.5)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});

function viewRule(id) {
    $.get(`/admin/gamification/points/${id}`, function(data) {
        $('#view-action').text(data.action);
        $('#view-points').text(data.points);
        $('#view-type').text(data.type);
        $('#view-status').text(data.status);
        $('#view-description').text(data.description);
        $('#view-conditions').text(data.conditions ? JSON.stringify(data.conditions, null, 2) : 'None');
        $('#view-created-at').text(new Date(data.created_at).toLocaleString());
        $('#view-total-triggered').text(data.total_triggered);
        $('#view-total-awarded').text(data.total_awarded);
        $('#view-last-triggered').text(data.last_triggered ? new Date(data.last_triggered).toLocaleString() : 'Never');
        $('#viewRuleModal').modal('show');
    });
}

function editRule(id) {
    $.get(`/admin/gamification/points/${id}/edit`, function(data) {
        $('#editRuleForm').attr('action', `/admin/gamification/points/${id}`);
        $('#edit-action').val(data.action);
        $('#edit-points').val(data.points);
        $('#edit-type').val(data.type);
        $('#edit-description').val(data.description);
        $('#edit-conditions').val(data.conditions ? JSON.stringify(data.conditions) : '');
        $('#edit-status').val(data.status);
        $('#editRuleModal').modal('show');
    });
}

function deleteRule(id) {
    $('#deleteRuleForm').attr('action', `/admin/gamification/points/${id}`);
    $('#deleteRuleModal').modal('show');
}
</script>
@endpush 