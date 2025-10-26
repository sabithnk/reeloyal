@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Gamification Notifications</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createNotificationModal">
                            <i class="fas fa-plus"></i> Create Notification
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalNotifications }}</h3>
                                    <p>Total Notifications</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-bell"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeNotifications }}</h3>
                                    <p>Active Notifications</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $totalSent }}</h3>
                                    <p>Total Sent</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-paper-plane"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $totalRead }}</h3>
                                    <p>Total Read</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-envelope-open"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Notification Types</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="typeDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Recent Notifications</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Type</th>
                                                    <th>Title</th>
                                                    <th>Sent</th>
                                                    <th>Read</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentNotifications as $notification)
                                                <tr>
                                                    <td>
                                                        <span class="badge badge-{{ $notification->type_color }}">
                                                            {{ ucfirst($notification->type) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $notification->title }}</td>
                                                    <td>{{ $notification->sent_count }}</td>
                                                    <td>{{ $notification->read_count }}</td>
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
                            <h3 class="card-title">Notifications List</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="notificationsTable">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Trigger</th>
                                        <th>Status</th>
                                        <th>Sent</th>
                                        <th>Read</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($notifications as $notification)
                                    <tr>
                                        <td>
                                            <div>
                                                <strong>{{ $notification->title }}</strong>
                                                <br>
                                                <small class="text-muted">{{ Str::limit($notification->content, 50) }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $notification->type_color }}">
                                                {{ ucfirst($notification->type) }}
                                            </span>
                                        </td>
                                        <td>{{ ucfirst($notification->trigger_type) }}</td>
                                        <td>
                                            <span class="badge badge-{{ $notification->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($notification->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $notification->sent_count }}</td>
                                        <td>{{ $notification->read_count }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewNotification({{ $notification->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editNotification({{ $notification->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteNotification({{ $notification->id }})">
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

<!-- Create Notification Modal -->
<div class="modal fade" id="createNotificationModal" tabindex="-1" role="dialog" aria-labelledby="createNotificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createNotificationModalLabel">Create Notification</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createNotificationForm" action="{{ route('admin.gamification.notifications.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="title">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="content">Content</label>
                        <textarea class="form-control" id="content" name="content" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select class="form-control" id="type" name="type" required>
                            <option value="achievement">Achievement</option>
                            <option value="level_up">Level Up</option>
                            <option value="reward">Reward</option>
                            <option value="task">Task</option>
                            <option value="points">Points</option>
                            <option value="badge">Badge</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="trigger_type">Trigger Type</label>
                        <select class="form-control" id="trigger_type" name="trigger_type" required>
                            <option value="immediate">Immediate</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="event">Event</option>
                        </select>
                    </div>
                    <div class="form-group trigger-fields scheduled-fields" style="display: none;">
                        <label for="scheduled_at">Schedule Date</label>
                        <input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at">
                    </div>
                    <div class="form-group trigger-fields event-fields" style="display: none;">
                        <label for="event_type">Event Type</label>
                        <select class="form-control" id="event_type" name="event_type">
                            <option value="points_earned">Points Earned</option>
                            <option value="level_reached">Level Reached</option>
                            <option value="badge_earned">Badge Earned</option>
                            <option value="task_completed">Task Completed</option>
                            <option value="reward_redeemed">Reward Redeemed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="target_audience">Target Audience</label>
                        <select class="form-control" id="target_audience" name="target_audience" required>
                            <option value="all">All Users</option>
                            <option value="level">Specific Level</option>
                            <option value="points">Minimum Points</option>
                            <option value="badge">Has Badge</option>
                        </select>
                    </div>
                    <div class="form-group target-fields level-fields" style="display: none;">
                        <label for="target_level">Target Level</label>
                        <input type="number" class="form-control" id="target_level" name="target_level" min="1">
                    </div>
                    <div class="form-group target-fields points-fields" style="display: none;">
                        <label for="target_points">Minimum Points</label>
                        <input type="number" class="form-control" id="target_points" name="target_points" min="0">
                    </div>
                    <div class="form-group target-fields badge-fields" style="display: none;">
                        <label for="target_badge">Target Badge</label>
                        <select class="form-control" id="target_badge" name="target_badge">
                            @foreach($badges as $badge)
                            <option value="{{ $badge->id }}">{{ $badge->name }}</option>
                            @endforeach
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
                    <button type="submit" class="btn btn-primary">Create Notification</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Notification Modal -->
<div class="modal fade" id="viewNotificationModal" tabindex="-1" role="dialog" aria-labelledby="viewNotificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewNotificationModalLabel">Notification Details</h5>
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
                                <th>Title</th>
                                <td id="view-title"></td>
                            </tr>
                            <tr>
                                <th>Content</th>
                                <td id="view-content"></td>
                            </tr>
                            <tr>
                                <th>Type</th>
                                <td id="view-type"></td>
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
                        <h6>Trigger Information</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Trigger Type</th>
                                <td id="view-trigger-type"></td>
                            </tr>
                            <tr>
                                <th>Scheduled At</th>
                                <td id="view-scheduled-at"></td>
                            </tr>
                            <tr>
                                <th>Event Type</th>
                                <td id="view-event-type"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Target Information</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Target Audience</th>
                                <td id="view-target-audience"></td>
                            </tr>
                            <tr>
                                <th>Target Level</th>
                                <td id="view-target-level"></td>
                            </tr>
                            <tr>
                                <th>Target Points</th>
                                <td id="view-target-points"></td>
                            </tr>
                            <tr>
                                <th>Target Badge</th>
                                <td id="view-target-badge"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <h6>Statistics</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Total Sent</th>
                                <td id="view-sent-count"></td>
                            </tr>
                            <tr>
                                <th>Total Read</th>
                                <td id="view-read-count"></td>
                            </tr>
                            <tr>
                                <th>Read Rate</th>
                                <td id="view-read-rate"></td>
                            </tr>
                            <tr>
                                <th>Last Sent</th>
                                <td id="view-last-sent"></td>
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

<!-- Edit Notification Modal -->
<div class="modal fade" id="editNotificationModal" tabindex="-1" role="dialog" aria-labelledby="editNotificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editNotificationModalLabel">Edit Notification</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editNotificationForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-title">Title</label>
                        <input type="text" class="form-control" id="edit-title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-content">Content</label>
                        <textarea class="form-control" id="edit-content" name="content" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-type">Type</label>
                        <select class="form-control" id="edit-type" name="type" required>
                            <option value="achievement">Achievement</option>
                            <option value="level_up">Level Up</option>
                            <option value="reward">Reward</option>
                            <option value="task">Task</option>
                            <option value="points">Points</option>
                            <option value="badge">Badge</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-trigger_type">Trigger Type</label>
                        <select class="form-control" id="edit-trigger_type" name="trigger_type" required>
                            <option value="immediate">Immediate</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="event">Event</option>
                        </select>
                    </div>
                    <div class="form-group edit-trigger-fields edit-scheduled-fields" style="display: none;">
                        <label for="edit-scheduled_at">Schedule Date</label>
                        <input type="datetime-local" class="form-control" id="edit-scheduled_at" name="scheduled_at">
                    </div>
                    <div class="form-group edit-trigger-fields edit-event-fields" style="display: none;">
                        <label for="edit-event_type">Event Type</label>
                        <select class="form-control" id="edit-event_type" name="event_type">
                            <option value="points_earned">Points Earned</option>
                            <option value="level_reached">Level Reached</option>
                            <option value="badge_earned">Badge Earned</option>
                            <option value="task_completed">Task Completed</option>
                            <option value="reward_redeemed">Reward Redeemed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-target_audience">Target Audience</label>
                        <select class="form-control" id="edit-target_audience" name="target_audience" required>
                            <option value="all">All Users</option>
                            <option value="level">Specific Level</option>
                            <option value="points">Minimum Points</option>
                            <option value="badge">Has Badge</option>
                        </select>
                    </div>
                    <div class="form-group edit-target-fields edit-level-fields" style="display: none;">
                        <label for="edit-target_level">Target Level</label>
                        <input type="number" class="form-control" id="edit-target_level" name="target_level" min="1">
                    </div>
                    <div class="form-group edit-target-fields edit-points-fields" style="display: none;">
                        <label for="edit-target_points">Minimum Points</label>
                        <input type="number" class="form-control" id="edit-target_points" name="target_points" min="0">
                    </div>
                    <div class="form-group edit-target-fields edit-badge-fields" style="display: none;">
                        <label for="edit-target_badge">Target Badge</label>
                        <select class="form-control" id="edit-target_badge" name="target_badge">
                            @foreach($badges as $badge)
                            <option value="{{ $badge->id }}">{{ $badge->name }}</option>
                            @endforeach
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
                    <button type="submit" class="btn btn-primary">Update Notification</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Notification Modal -->
<div class="modal fade" id="deleteNotificationModal" tabindex="-1" role="dialog" aria-labelledby="deleteNotificationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteNotificationModalLabel">Delete Notification</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this notification? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteNotificationForm" method="POST" style="display: inline;">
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
    $('#notificationsTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": true,
    });

    // Initialize type distribution chart
    const ctx = document.getElementById('typeDistributionChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($typeLabels) !!},
            datasets: [{
                data: {!! json_encode($typeData) !!},
                backgroundColor: [
                    'rgba(255, 99, 132, 0.5)',
                    'rgba(54, 162, 235, 0.5)',
                    'rgba(255, 206, 86, 0.5)',
                    'rgba(75, 192, 192, 0.5)',
                    'rgba(153, 102, 255, 0.5)',
                    'rgba(255, 159, 64, 0.5)',
                    'rgba(199, 199, 199, 0.5)',
                ],
                borderColor: [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)',
                    'rgba(199, 199, 199, 1)',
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

    // Handle trigger type change
    $('#trigger_type, #edit-trigger_type').change(function() {
        const isEdit = $(this).attr('id').startsWith('edit-');
        const prefix = isEdit ? 'edit-' : '';
        const fields = $(`.${prefix}trigger-fields`);
        fields.hide();
        
        const selectedType = $(this).val();
        if (selectedType === 'scheduled') {
            $(`.${prefix}scheduled-fields`).show();
        } else if (selectedType === 'event') {
            $(`.${prefix}event-fields`).show();
        }
    });

    // Handle target audience change
    $('#target_audience, #edit-target_audience').change(function() {
        const isEdit = $(this).attr('id').startsWith('edit-');
        const prefix = isEdit ? 'edit-' : '';
        const fields = $(`.${prefix}target-fields`);
        fields.hide();
        
        const selectedAudience = $(this).val();
        if (selectedAudience === 'level') {
            $(`.${prefix}level-fields`).show();
        } else if (selectedAudience === 'points') {
            $(`.${prefix}points-fields`).show();
        } else if (selectedAudience === 'badge') {
            $(`.${prefix}badge-fields`).show();
        }
    });
});

function viewNotification(id) {
    $.get(`/admin/gamification/notifications/${id}`, function(data) {
        $('#view-title').text(data.title);
        $('#view-content').text(data.content);
        $('#view-type').html(`<span class="badge badge-${data.type_color}">${data.type}</span>`);
        $('#view-status').html(`<span class="badge badge-${data.status === 'active' ? 'success' : 'danger'}">${data.status}</span>`);
        $('#view-trigger-type').text(data.trigger_type);
        $('#view-scheduled-at').text(data.scheduled_at ? new Date(data.scheduled_at).toLocaleString() : 'N/A');
        $('#view-event-type').text(data.event_type || 'N/A');
        $('#view-target-audience').text(data.target_audience);
        $('#view-target-level').text(data.target_level || 'N/A');
        $('#view-target-points').text(data.target_points || 'N/A');
        $('#view-target-badge').text(data.target_badge || 'N/A');
        $('#view-sent-count').text(data.sent_count);
        $('#view-read-count').text(data.read_count);
        $('#view-read-rate').text(data.read_rate + '%');
        $('#view-last-sent').text(data.last_sent ? new Date(data.last_sent).toLocaleString() : 'Never');
        $('#viewNotificationModal').modal('show');
    });
}

function editNotification(id) {
    $.get(`/admin/gamification/notifications/${id}/edit`, function(data) {
        $('#editNotificationForm').attr('action', `/admin/gamification/notifications/${id}`);
        $('#edit-title').val(data.title);
        $('#edit-content').val(data.content);
        $('#edit-type').val(data.type);
        $('#edit-trigger_type').val(data.trigger_type);
        $('#edit-scheduled_at').val(data.scheduled_at);
        $('#edit-event_type').val(data.event_type);
        $('#edit-target_audience').val(data.target_audience);
        $('#edit-target_level').val(data.target_level);
        $('#edit-target_points').val(data.target_points);
        $('#edit-target_badge').val(data.target_badge);
        $('#edit-status').val(data.status);
        
        // Trigger change events to show/hide appropriate fields
        $('#edit-trigger_type').trigger('change');
        $('#edit-target_audience').trigger('change');
        
        $('#editNotificationModal').modal('show');
    });
}

function deleteNotification(id) {
    $('#deleteNotificationForm').attr('action', `/admin/gamification/notifications/${id}`);
    $('#deleteNotificationModal').modal('show');
}
</script>
@endpush 