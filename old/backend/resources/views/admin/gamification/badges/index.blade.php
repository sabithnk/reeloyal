@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Badges</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createBadgeModal">
                            <i class="fas fa-plus"></i> Create Badge
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalBadges }}</h3>
                                    <p>Total Badges</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-award"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeBadges }}</h3>
                                    <p>Active Badges</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $totalAwards }}</h3>
                                    <p>Total Awards</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-medal"></i>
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
                                    <h3 class="card-title">Badge Categories</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="categoryDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Recent Awards</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Badge</th>
                                                    <th>Points</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentAwards as $award)
                                                <tr>
                                                    <td>{{ $award->user->name }}</td>
                                                    <td>{{ $award->badge->name }}</td>
                                                    <td>{{ $award->points_earned }}</td>
                                                    <td>{{ $award->created_at->format('Y-m-d H:i') }}</td>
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
                            <h3 class="card-title">Badges List</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="badgesTable">
                                <thead>
                                    <tr>
                                        <th>Badge</th>
                                        <th>Category</th>
                                        <th>Points</th>
                                        <th>Status</th>
                                        <th>Awards</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($badges as $badge)
                                    <tr>
                                        <td>
                                            <div>
                                                <strong>{{ $badge->name }}</strong>
                                                <br>
                                                <small class="text-muted">{{ Str::limit($badge->description, 50) }}</small>
                                            </div>
                                        </td>
                                        <td>{{ ucfirst($badge->category) }}</td>
                                        <td>{{ $badge->points }}</td>
                                        <td>
                                            <span class="badge badge-{{ $badge->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($badge->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $badge->awards_count }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewBadge({{ $badge->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editBadge({{ $badge->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteBadge({{ $badge->id }})">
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

<!-- Create Badge Modal -->
<div class="modal fade" id="createBadgeModal" tabindex="-1" role="dialog" aria-labelledby="createBadgeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createBadgeModalLabel">Create Badge</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createBadgeForm" action="{{ route('admin.gamification.badges.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Badge Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="achievement">Achievement</option>
                            <option value="milestone">Milestone</option>
                            <option value="special">Special</option>
                            <option value="event">Event</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="points">Points</label>
                        <input type="number" class="form-control" id="points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="criteria">Award Criteria</label>
                        <textarea class="form-control" id="criteria" name="criteria" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="icon">Badge Icon</label>
                        <input type="file" class="form-control-file" id="icon" name="icon" accept="image/*" required>
                        <small class="form-text text-muted">Recommended size: 128x128 pixels</small>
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
                    <button type="submit" class="btn btn-primary">Create Badge</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Badge Modal -->
<div class="modal fade" id="viewBadgeModal" tabindex="-1" role="dialog" aria-labelledby="viewBadgeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewBadgeModalLabel">Badge Details</h5>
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
                        <h6>Badge Details</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Points</th>
                                <td id="view-points"></td>
                            </tr>
                            <tr>
                                <th>Award Criteria</th>
                                <td id="view-criteria"></td>
                            </tr>
                            <tr>
                                <th>Icon</th>
                                <td id="view-icon"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Statistics</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Total Awards</th>
                                <td id="view-awards"></td>
                            </tr>
                            <tr>
                                <th>Total Points Awarded</th>
                                <td id="view-points-awarded"></td>
                            </tr>
                            <tr>
                                <th>Last Awarded</th>
                                <td id="view-last-awarded"></td>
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

<!-- Edit Badge Modal -->
<div class="modal fade" id="editBadgeModal" tabindex="-1" role="dialog" aria-labelledby="editBadgeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editBadgeModalLabel">Edit Badge</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editBadgeForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-name">Badge Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-description">Description</label>
                        <textarea class="form-control" id="edit-description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-category">Category</label>
                        <select class="form-control" id="edit-category" name="category" required>
                            <option value="achievement">Achievement</option>
                            <option value="milestone">Milestone</option>
                            <option value="special">Special</option>
                            <option value="event">Event</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-points">Points</label>
                        <input type="number" class="form-control" id="edit-points" name="points" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-criteria">Award Criteria</label>
                        <textarea class="form-control" id="edit-criteria" name="criteria" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-icon">Badge Icon</label>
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
                    <button type="submit" class="btn btn-primary">Update Badge</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Badge Modal -->
<div class="modal fade" id="deleteBadgeModal" tabindex="-1" role="dialog" aria-labelledby="deleteBadgeModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteBadgeModalLabel">Delete Badge</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this badge? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteBadgeForm" method="POST" style="display: inline;">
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
    $('#badgesTable').DataTable({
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
                ],
                borderColor: [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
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

function viewBadge(id) {
    $.get(`/admin/gamification/badges/${id}`, function(data) {
        $('#view-name').text(data.name);
        $('#view-description').text(data.description);
        $('#view-category').text(data.category);
        $('#view-status').html(`<span class="badge badge-${data.status === 'active' ? 'success' : 'danger'}">${data.status}</span>`);
        $('#view-points').text(data.points);
        $('#view-criteria').text(data.criteria);
        $('#view-icon').html(`<img src="${data.icon_url}" alt="${data.name}" class="img-thumbnail" style="max-width: 100px;">`);
        $('#view-awards').text(data.awards_count);
        $('#view-points-awarded').text(data.points_awarded);
        $('#view-last-awarded').text(data.last_awarded ? new Date(data.last_awarded).toLocaleString() : 'Never');
        $('#viewBadgeModal').modal('show');
    });
}

function editBadge(id) {
    $.get(`/admin/gamification/badges/${id}/edit`, function(data) {
        $('#editBadgeForm').attr('action', `/admin/gamification/badges/${id}`);
        $('#edit-name').val(data.name);
        $('#edit-description').val(data.description);
        $('#edit-category').val(data.category);
        $('#edit-points').val(data.points);
        $('#edit-criteria').val(data.criteria);
        $('#edit-status').val(data.status);
        $('#editBadgeModal').modal('show');
    });
}

function deleteBadge(id) {
    $('#deleteBadgeForm').attr('action', `/admin/gamification/badges/${id}`);
    $('#deleteBadgeModal').modal('show');
}
</script>
@endpush 