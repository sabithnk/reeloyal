@extends('admin.layouts.app')

@section('title', 'Manage Tasks')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tasks</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createTaskModal">
                            <i class="fas fa-plus"></i> Create Task
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalTasks }}</h3>
                                    <p>Total Tasks</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-tasks"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeTasks }}</h3>
                                    <p>Active Tasks</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $totalCompletions }}</h3>
                                    <p>Total Completions</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $totalPoints }}</h3>
                                    <p>Points Awarded</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Task Categories</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="categoryDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Recent Completions</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Task</th>
                                                    <th>Points</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentCompletions as $completion)
                                                <tr>
                                                    <td>{{ $completion->user->name }}</td>
                                                    <td>{{ $completion->task->name }}</td>
                                                    <td>{{ $completion->points_earned }}</td>
                                                    <td>{{ $completion->created_at->format('Y-m-d H:i') }}</td>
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
                            <h3 class="card-title">Tasks List</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="tasksTable">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Category</th>
                                        <th>Points</th>
                                        <th>Status</th>
                                        <th>Completions</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tasks as $task)
                                    <tr>
                                        <td>
                                            <div>
                                                <strong>{{ $task->name }}</strong>
                                                <br>
                                                <small class="text-muted">{{ Str::limit($task->description, 50) }}</small>
                                            </div>
                                        </td>
                                        <td>{{ ucfirst($task->category) }}</td>
                                        <td>{{ $task->points }}</td>
                                        <td>
                                            <span class="badge badge-{{ $task->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($task->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $task->completions_count }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewTask({{ $task->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editTask({{ $task->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteTask({{ $task->id }})">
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

<!-- Create Task Modal -->
<div class="modal fade" id="createTaskModal" tabindex="-1" role="dialog" aria-labelledby="createTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createTaskModalLabel">Create Task</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createTaskForm" action="{{ route('admin.gamification.tasks.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Task Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="profile">Profile</option>
                            <option value="social">Social</option>
                            <option value="purchase">Purchase</option>
                            <option value="referral">Referral</option>
                            <option value="review">Review</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="points">Points</label>
                        <input type="number" class="form-control" id="points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="completion_criteria">Completion Criteria</label>
                        <textarea class="form-control" id="completion_criteria" name="completion_criteria" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="frequency">Frequency</label>
                        <select class="form-control" id="frequency" name="frequency" required>
                            <option value="once">Once</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Task Modal -->
<div class="modal fade" id="viewTaskModal" tabindex="-1" role="dialog" aria-labelledby="viewTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewTaskModalLabel">Task Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <h6>Basic Information</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Name</th>
                                <td id="view-name"></td>
                            </tr>
                            <tr>
                                <th>Description</th>
                                <td id="view-description"></td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td id="view-category"></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td id="view-status"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h6>Task Details</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Points</th>
                                <td id="view-points"></td>
                            </tr>
                            <tr>
                                <th>Completion Criteria</th>
                                <td id="view-completion-criteria"></td>
                            </tr>
                            <tr>
                                <th>Frequency</th>
                                <td id="view-frequency"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Statistics</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Total Completions</th>
                                <td id="view-completions"></td>
                            </tr>
                            <tr>
                                <th>Total Points Awarded</th>
                                <td id="view-points-awarded"></td>
                            </tr>
                            <tr>
                                <th>Last Completion</th>
                                <td id="view-last-completion"></td>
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

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" role="dialog" aria-labelledby="editTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editTaskModalLabel">Edit Task</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editTaskForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-name">Task Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-description">Description</label>
                        <textarea class="form-control" id="edit-description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-category">Category</label>
                        <select class="form-control" id="edit-category" name="category" required>
                            <option value="profile">Profile</option>
                            <option value="social">Social</option>
                            <option value="purchase">Purchase</option>
                            <option value="referral">Referral</option>
                            <option value="review">Review</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-points">Points</label>
                        <input type="number" class="form-control" id="edit-points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-completion_criteria">Completion Criteria</label>
                        <textarea class="form-control" id="edit-completion_criteria" name="completion_criteria" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-frequency">Frequency</label>
                        <select class="form-control" id="edit-frequency" name="frequency" required>
                            <option value="once">Once</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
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
                    <button type="submit" class="btn btn-primary">Update Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Task Modal -->
<div class="modal fade" id="deleteTaskModal" tabindex="-1" role="dialog" aria-labelledby="deleteTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTaskModalLabel">Delete Task</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this task? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteTaskForm" method="POST" style="display: inline;">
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
    $('#tasksTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": true,
    });

    // Initialize category distribution chart
    const ctx = document.getElementById('categoryDistributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($categoryLabels) !!},
            datasets: [{
                data: {!! json_encode($categoryData) !!},
                backgroundColor: [
                    'rgba(255, 99, 132, 0.5)',
                    'rgba(54, 162, 235, 0.5)',
                    'rgba(255, 206, 86, 0.5)',
                    'rgba(75, 192, 192, 0.5)',
                    'rgba(153, 102, 255, 0.5)',
                    'rgba(255, 159, 64, 0.5)',
                ],
                borderColor: [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)',
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });
});

function viewTask(id) {
    $.get(`/admin/gamification/tasks/${id}`, function(data) {
        $('#view-name').text(data.name);
        $('#view-description').text(data.description);
        $('#view-category').text(data.category);
        $('#view-status').html(`<span class="badge badge-${data.status === 'active' ? 'success' : 'danger'}">${data.status}</span>`);
        $('#view-points').text(data.points);
        $('#view-completion-criteria').text(data.completion_criteria);
        $('#view-frequency').text(data.frequency);
        $('#view-completions').text(data.completions_count);
        $('#view-points-awarded').text(data.points_awarded);
        $('#view-last-completion').text(data.last_completion ? new Date(data.last_completion).toLocaleString() : 'Never');
        $('#viewTaskModal').modal('show');
    });
}

function editTask(id) {
    $.get(`/admin/gamification/tasks/${id}/edit`, function(data) {
        $('#editTaskForm').attr('action', `/admin/gamification/tasks/${id}`);
        $('#edit-name').val(data.name);
        $('#edit-description').val(data.description);
        $('#edit-category').val(data.category);
        $('#edit-points').val(data.points);
        $('#edit-completion_criteria').val(data.completion_criteria);
        $('#edit-frequency').val(data.frequency);
        $('#edit-status').val(data.status);
        $('#editTaskModal').modal('show');
    });
}

function deleteTask(id) {
    $('#deleteTaskForm').attr('action', `/admin/gamification/tasks/${id}`);
    $('#deleteTaskModal').modal('show');
}
</script>
@endpush 