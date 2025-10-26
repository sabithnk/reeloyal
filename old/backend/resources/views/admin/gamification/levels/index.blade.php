@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Gamification Levels</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createLevelModal">
                            <i class="fas fa-plus"></i> Create Level
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalLevels }}</h3>
                                    <p>Total Levels</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeUsers }}</h3>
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
                                    <h3>{{ $averageLevel }}</h3>
                                    <p>Average Level</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $maxLevel }}</h3>
                                    <p>Max Level</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Level Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="levelDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Top Users</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Level</th>
                                                    <th>Points</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($topUsers as $user)
                                                <tr>
                                                    <td>{{ $user->name }}</td>
                                                    <td>{{ $user->level }}</td>
                                                    <td>{{ number_format($user->total_points) }}</td>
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
                            <h3 class="card-title">Level Configuration</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="levelsTable">
                                <thead>
                                    <tr>
                                        <th>Level</th>
                                        <th>Name</th>
                                        <th>Required Points</th>
                                        <th>Benefits</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($levels as $level)
                                    <tr>
                                        <td>{{ $level->level }}</td>
                                        <td>{{ $level->name }}</td>
                                        <td>{{ number_format($level->required_points) }}</td>
                                        <td>{{ Str::limit($level->benefits, 50) }}</td>
                                        <td>
                                            <span class="badge badge-{{ $level->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($level->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewLevel({{ $level->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editLevel({{ $level->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteLevel({{ $level->id }})">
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

<!-- Create Level Modal -->
<div class="modal fade" id="createLevelModal" tabindex="-1" role="dialog" aria-labelledby="createLevelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createLevelModalLabel">Create Level</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createLevelForm" action="{{ route('admin.gamification.levels.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="level">Level Number</label>
                        <input type="number" class="form-control" id="level" name="level" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="name">Level Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="required_points">Required Points</label>
                        <input type="number" class="form-control" id="required_points" name="required_points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="benefits">Benefits</label>
                        <textarea class="form-control" id="benefits" name="benefits" rows="3"></textarea>
                        <small class="form-text text-muted">List the benefits users get at this level</small>
                    </div>
                    <div class="form-group">
                        <label for="icon">Level Icon</label>
                        <input type="file" class="form-control-file" id="icon" name="icon" accept="image/*">
                        <small class="form-text text-muted">Optional icon for this level</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Level</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Level Modal -->
<div class="modal fade" id="viewLevelModal" tabindex="-1" role="dialog" aria-labelledby="viewLevelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewLevelModalLabel">Level Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img id="view-icon" src="" alt="Level Icon" class="img-fluid mb-3" style="max-width: 100px;">
                    </div>
                    <div class="col-md-8">
                        <table class="table table-bordered">
                            <tr>
                                <th>Level</th>
                                <td id="view-level"></td>
                            </tr>
                            <tr>
                                <th>Name</th>
                                <td id="view-name"></td>
                            </tr>
                            <tr>
                                <th>Required Points</th>
                                <td id="view-required-points"></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td id="view-status"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-12">
                        <h6>Benefits</h6>
                        <div id="view-benefits" class="p-3 bg-light"></div>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-12">
                        <h6>Statistics</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Total Users</th>
                                <td id="view-total-users"></td>
                            </tr>
                            <tr>
                                <th>Percentage of Users</th>
                                <td id="view-percentage"></td>
                            </tr>
                            <tr>
                                <th>Last User Reached</th>
                                <td id="view-last-user"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Level Modal -->
<div class="modal fade" id="editLevelModal" tabindex="-1" role="dialog" aria-labelledby="editLevelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editLevelModalLabel">Edit Level</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editLevelForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-level">Level Number</label>
                        <input type="number" class="form-control" id="edit-level" name="level" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-name">Level Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-required_points">Required Points</label>
                        <input type="number" class="form-control" id="edit-required_points" name="required_points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-benefits">Benefits</label>
                        <textarea class="form-control" id="edit-benefits" name="benefits" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-icon">Level Icon</label>
                        <input type="file" class="form-control-file" id="edit-icon" name="icon" accept="image/*">
                        <small class="form-text text-muted">Leave empty to keep current icon</small>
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
                    <button type="submit" class="btn btn-primary">Update Level</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Level Modal -->
<div class="modal fade" id="deleteLevelModal" tabindex="-1" role="dialog" aria-labelledby="deleteLevelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteLevelModalLabel">Delete Level</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this level? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteLevelForm" method="POST" style="display: inline;">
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
    $('#levelsTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": true,
    });

    // Initialize level distribution chart
    const ctx = document.getElementById('levelDistributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($distributionLabels) !!},
            datasets: [{
                label: 'Users per Level',
                data: {!! json_encode($distributionData) !!},
                backgroundColor: 'rgba(75, 192, 192, 0.5)',
                borderColor: 'rgba(75, 192, 192, 1)',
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

function viewLevel(id) {
    $.get(`/admin/gamification/levels/${id}`, function(data) {
        $('#view-icon').attr('src', data.icon_url);
        $('#view-level').text(data.level);
        $('#view-name').text(data.name);
        $('#view-required-points').text(data.required_points);
        $('#view-status').text(data.status);
        $('#view-benefits').html(data.benefits);
        $('#view-total-users').text(data.total_users);
        $('#view-percentage').text(data.percentage + '%');
        $('#view-last-user').text(data.last_user ? data.last_user.name + ' (' + new Date(data.last_user.reached_at).toLocaleString() + ')' : 'None');
        $('#viewLevelModal').modal('show');
    });
}

function editLevel(id) {
    $.get(`/admin/gamification/levels/${id}/edit`, function(data) {
        $('#editLevelForm').attr('action', `/admin/gamification/levels/${id}`);
        $('#edit-level').val(data.level);
        $('#edit-name').val(data.name);
        $('#edit-required_points').val(data.required_points);
        $('#edit-benefits').val(data.benefits);
        $('#edit-status').val(data.status);
        $('#editLevelModal').modal('show');
    });
}

function deleteLevel(id) {
    $('#deleteLevelForm').attr('action', `/admin/gamification/levels/${id}`);
    $('#deleteLevelModal').modal('show');
}
</script>
@endpush 