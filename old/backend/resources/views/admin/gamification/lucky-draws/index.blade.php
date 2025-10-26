@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Lucky Draws</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createDrawModal">
                            <i class="fas fa-plus"></i> New Draw
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalDraws }}</h3>
                                    <p>Total Draws</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-gift"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeDraws }}</h3>
                                    <p>Active Draws</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $totalParticipants }}</h3>
                                    <p>Total Participants</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $totalWinners }}</h3>
                                    <p>Total Winners</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-trophy"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Draw List -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Participants</th>
                                    <th>Winners</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($draws as $draw)
                                <tr>
                                    <td>{{ $draw->name }}</td>
                                    <td>{{ ucfirst($draw->type) }}</td>
                                    <td>{{ $draw->start_date->format('M d, Y') }}</td>
                                    <td>{{ $draw->end_date->format('M d, Y') }}</td>
                                    <td>{{ $draw->participants_count }}</td>
                                    <td>{{ $draw->winners_count }}</td>
                                    <td>
                                        <span class="badge badge-{{ $draw->status === 'active' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($draw->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info view-draw" data-id="{{ $draw->id }}">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary edit-draw" data-id="{{ $draw->id }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-draw" data-id="{{ $draw->id }}">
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

<!-- Create Draw Modal -->
<div class="modal fade" id="createDrawModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Draw</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="createDrawForm" action="{{ route('admin.gamification.lucky-draws.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select class="form-control" name="type" required>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="special">Special</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="datetime-local" class="form-control" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="datetime-local" class="form-control" name="end_date" required>
                    </div>
                    <div class="form-group">
                        <label>Entry Cost (Points)</label>
                        <input type="number" class="form-control" name="entry_cost" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Max Participants</label>
                        <input type="number" class="form-control" name="max_participants" min="0">
                    </div>
                    <div class="form-group">
                        <label>Number of Winners</label>
                        <input type="number" class="form-control" name="number_of_winners" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Prize Description</label>
                        <textarea class="form-control" name="prize_description" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Draw</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Draw Modal -->
<div class="modal fade" id="viewDrawModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Draw Details</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Basic Information</h6>
                        <table class="table table-sm">
                            <tr>
                                <th>Name:</th>
                                <td id="view-name"></td>
                            </tr>
                            <tr>
                                <th>Type:</th>
                                <td id="view-type"></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td id="view-status"></td>
                            </tr>
                            <tr>
                                <th>Start Date:</th>
                                <td id="view-start-date"></td>
                            </tr>
                            <tr>
                                <th>End Date:</th>
                                <td id="view-end-date"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Draw Details</h6>
                        <table class="table table-sm">
                            <tr>
                                <th>Entry Cost:</th>
                                <td id="view-entry-cost"></td>
                            </tr>
                            <tr>
                                <th>Max Participants:</th>
                                <td id="view-max-participants"></td>
                            </tr>
                            <tr>
                                <th>Number of Winners:</th>
                                <td id="view-number-of-winners"></td>
                            </tr>
                            <tr>
                                <th>Current Participants:</th>
                                <td id="view-participants-count"></td>
                            </tr>
                            <tr>
                                <th>Winners:</th>
                                <td id="view-winners-count"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Prize Description</h6>
                        <p id="view-prize-description"></p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Recent Winners</h6>
                        <div class="table-responsive">
                            <table class="table table-sm" id="winners-table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Won At</th>
                                        <th>Prize</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Draw Modal -->
<div class="modal fade" id="editDrawModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Draw</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="editDrawForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select class="form-control" name="type" required>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="special">Special</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="datetime-local" class="form-control" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="datetime-local" class="form-control" name="end_date" required>
                    </div>
                    <div class="form-group">
                        <label>Entry Cost (Points)</label>
                        <input type="number" class="form-control" name="entry_cost" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Max Participants</label>
                        <input type="number" class="form-control" name="max_participants" min="0">
                    </div>
                    <div class="form-group">
                        <label>Number of Winners</label>
                        <input type="number" class="form-control" name="number_of_winners" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Prize Description</label>
                        <textarea class="form-control" name="prize_description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Draw</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Draw Modal -->
<div class="modal fade" id="deleteDrawModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Draw</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this draw? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteDrawForm" method="POST" style="display: inline;">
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
<script>
$(document).ready(function() {
    // View Draw
    $('.view-draw').click(function() {
        const id = $(this).data('id');
        $.get(`/admin/gamification/lucky-draws/${id}`, function(draw) {
            $('#view-name').text(draw.name);
            $('#view-type').text(draw.type);
            $('#view-status').text(draw.status);
            $('#view-start-date').text(new Date(draw.start_date).toLocaleString());
            $('#view-end-date').text(new Date(draw.end_date).toLocaleString());
            $('#view-entry-cost').text(draw.entry_cost + ' points');
            $('#view-max-participants').text(draw.max_participants || 'Unlimited');
            $('#view-number-of-winners').text(draw.number_of_winners);
            $('#view-participants-count').text(draw.participants_count);
            $('#view-winners-count').text(draw.winners_count);
            $('#view-prize-description').text(draw.prize_description);
            
            // Populate winners table
            const winnersTable = $('#winners-table tbody');
            winnersTable.empty();
            draw.winners.forEach(winner => {
                winnersTable.append(`
                    <tr>
                        <td>${winner.user.name}</td>
                        <td>${new Date(winner.created_at).toLocaleString()}</td>
                        <td>${winner.prize_description}</td>
                    </tr>
                `);
            });
            
            $('#viewDrawModal').modal('show');
        });
    });

    // Edit Draw
    $('.edit-draw').click(function() {
        const id = $(this).data('id');
        $.get(`/admin/gamification/lucky-draws/${id}/edit`, function(draw) {
            const form = $('#editDrawForm');
            form.attr('action', `/admin/gamification/lucky-draws/${id}`);
            form.find('[name="name"]').val(draw.name);
            form.find('[name="description"]').val(draw.description);
            form.find('[name="type"]').val(draw.type);
            form.find('[name="start_date"]').val(draw.start_date);
            form.find('[name="end_date"]').val(draw.end_date);
            form.find('[name="entry_cost"]').val(draw.entry_cost);
            form.find('[name="max_participants"]').val(draw.max_participants);
            form.find('[name="number_of_winners"]').val(draw.number_of_winners);
            form.find('[name="prize_description"]').val(draw.prize_description);
            form.find('[name="status"]').val(draw.status);
            $('#editDrawModal').modal('show');
        });
    });

    // Delete Draw
    $('.delete-draw').click(function() {
        const id = $(this).data('id');
        $('#deleteDrawForm').attr('action', `/admin/gamification/lucky-draws/${id}`);
        $('#deleteDrawModal').modal('show');
    });
});
</script>
@endpush 