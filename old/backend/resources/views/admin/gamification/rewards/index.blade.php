@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Gamification Rewards</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createRewardModal">
                            <i class="fas fa-plus"></i> Create Reward
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $totalRewards }}</h3>
                                    <p>Total Rewards</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-gift"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $activeRewards }}</h3>
                                    <p>Active Rewards</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $totalRedeemed }}</h3>
                                    <p>Total Redeemed</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ number_format($totalPointsSpent) }}</h3>
                                    <p>Points Spent</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-coins"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Reward Categories</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="categoryDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Recent Redemptions</h3>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Reward</th>
                                                    <th>Points</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentRedemptions as $redemption)
                                                <tr>
                                                    <td>{{ $redemption->user->name }}</td>
                                                    <td>{{ $redemption->reward->name }}</td>
                                                    <td>{{ number_format($redemption->points_spent) }}</td>
                                                    <td>{{ $redemption->created_at->format('Y-m-d H:i') }}</td>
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
                            <h3 class="card-title">Rewards List</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-striped" id="rewardsTable">
                                <thead>
                                    <tr>
                                        <th>Reward</th>
                                        <th>Category</th>
                                        <th>Points</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rewards as $reward)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                @if($reward->image_path)
                                                <img src="{{ asset('storage/' . $reward->image_path) }}" 
                                                     alt="{{ $reward->name }}" 
                                                     class="img-thumbnail mr-2" 
                                                     style="max-width: 40px;">
                                                @endif
                                                <div>
                                                    <strong>{{ $reward->name }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ Str::limit($reward->description, 50) }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ ucfirst($reward->category) }}</td>
                                        <td>{{ number_format($reward->points_required) }}</td>
                                        <td>
                                            @if($reward->is_unlimited)
                                            <span class="badge badge-info">Unlimited</span>
                                            @else
                                            {{ $reward->stock_available }} / {{ $reward->stock_total }}
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $reward->status === 'active' ? 'success' : 'danger' }}">
                                                {{ ucfirst($reward->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="viewReward({{ $reward->id }})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="editReward({{ $reward->id }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteReward({{ $reward->id }})">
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

<!-- Create Reward Modal -->
<div class="modal fade" id="createRewardModal" tabindex="-1" role="dialog" aria-labelledby="createRewardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createRewardModalLabel">Create Reward</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createRewardForm" action="{{ route('admin.gamification.rewards.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Reward Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="discount">Discount</option>
                            <option value="product">Product</option>
                            <option value="service">Service</option>
                            <option value="voucher">Voucher</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="points_required">Points Required</label>
                        <input type="number" class="form-control" id="points_required" name="points_required" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="image">Reward Image</label>
                        <input type="file" class="form-control-file" id="image" name="image" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label for="valid_from">Valid From</label>
                        <input type="datetime-local" class="form-control" id="valid_from" name="valid_from">
                    </div>
                    <div class="form-group">
                        <label for="valid_until">Valid Until</label>
                        <input type="datetime-local" class="form-control" id="valid_until" name="valid_until">
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="is_unlimited" name="is_unlimited">
                            <label class="custom-control-label" for="is_unlimited">Unlimited Stock</label>
                        </div>
                    </div>
                    <div class="form-group stock-fields">
                        <label for="stock_total">Total Stock</label>
                        <input type="number" class="form-control" id="stock_total" name="stock_total" min="0">
                    </div>
                    <div class="form-group">
                        <label for="redemption_limit">Redemption Limit per User</label>
                        <input type="number" class="form-control" id="redemption_limit" name="redemption_limit" min="0">
                        <small class="form-text text-muted">Leave empty for unlimited redemptions</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Reward</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Reward Modal -->
<div class="modal fade" id="viewRewardModal" tabindex="-1" role="dialog" aria-labelledby="viewRewardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRewardModalLabel">Reward Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img id="view-image" src="" alt="Reward" class="img-fluid mb-3" style="max-width: 200px;">
                    </div>
                    <div class="col-md-8">
                        <h6>Basic Information</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Name</th>
                                <td id="view-name"></td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td id="view-category"></td>
                            </tr>
                            <tr>
                                <th>Points Required</th>
                                <td id="view-points"></td>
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
                        <h6>Additional Information</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Description</th>
                                <td id="view-description"></td>
                            </tr>
                            <tr>
                                <th>Valid From</th>
                                <td id="view-valid-from"></td>
                            </tr>
                            <tr>
                                <th>Valid Until</th>
                                <td id="view-valid-until"></td>
                            </tr>
                            <tr>
                                <th>Stock</th>
                                <td id="view-stock"></td>
                            </tr>
                            <tr>
                                <th>Redemption Limit</th>
                                <td id="view-redemption-limit"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Statistics</h6>
                        <table class="table table-bordered">
                            <tr>
                                <th>Total Redeemed</th>
                                <td id="view-total-redeemed"></td>
                            </tr>
                            <tr>
                                <th>Points Spent</th>
                                <td id="view-points-spent"></td>
                            </tr>
                            <tr>
                                <th>Last Redeemed</th>
                                <td id="view-last-redeemed"></td>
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

<!-- Edit Reward Modal -->
<div class="modal fade" id="editRewardModal" tabindex="-1" role="dialog" aria-labelledby="editRewardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editRewardModalLabel">Edit Reward</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editRewardForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-name">Reward Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-category">Category</label>
                        <select class="form-control" id="edit-category" name="category" required>
                            <option value="discount">Discount</option>
                            <option value="product">Product</option>
                            <option value="service">Service</option>
                            <option value="voucher">Voucher</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-points_required">Points Required</label>
                        <input type="number" class="form-control" id="edit-points_required" name="points_required" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-description">Description</label>
                        <textarea class="form-control" id="edit-description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-image">Reward Image</label>
                        <input type="file" class="form-control-file" id="edit-image" name="image" accept="image/*">
                        <small class="form-text text-muted">Leave empty to keep current image</small>
                    </div>
                    <div class="form-group">
                        <label for="edit-valid_from">Valid From</label>
                        <input type="datetime-local" class="form-control" id="edit-valid_from" name="valid_from">
                    </div>
                    <div class="form-group">
                        <label for="edit-valid_until">Valid Until</label>
                        <input type="datetime-local" class="form-control" id="edit-valid_until" name="valid_until">
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="edit-is_unlimited" name="is_unlimited">
                            <label class="custom-control-label" for="edit-is_unlimited">Unlimited Stock</label>
                        </div>
                    </div>
                    <div class="form-group edit-stock-fields">
                        <label for="edit-stock_total">Total Stock</label>
                        <input type="number" class="form-control" id="edit-stock_total" name="stock_total" min="0">
                    </div>
                    <div class="form-group">
                        <label for="edit-redemption_limit">Redemption Limit per User</label>
                        <input type="number" class="form-control" id="edit-redemption_limit" name="redemption_limit" min="0">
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
                    <button type="submit" class="btn btn-primary">Update Reward</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Reward Modal -->
<div class="modal fade" id="deleteRewardModal" tabindex="-1" role="dialog" aria-labelledby="deleteRewardModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteRewardModalLabel">Delete Reward</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this reward? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteRewardForm" method="POST" style="display: inline;">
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
    $('#rewardsTable').DataTable({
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

    // Handle unlimited stock checkbox
    $('#is_unlimited, #edit-is_unlimited').change(function() {
        const stockFields = $(this).is(':checked') ? 
            $('.stock-fields') : 
            $('.edit-stock-fields');
        stockFields.toggle(!$(this).is(':checked'));
    });
});

function viewReward(id) {
    $.get(`/admin/gamification/rewards/${id}`, function(data) {
        $('#view-image').attr('src', data.image_url);
        $('#view-name').text(data.name);
        $('#view-category').text(data.category);
        $('#view-points').text(data.points_required);
        $('#view-status').text(data.status);
        $('#view-description').text(data.description);
        $('#view-valid-from').text(data.valid_from ? new Date(data.valid_from).toLocaleString() : 'N/A');
        $('#view-valid-until').text(data.valid_until ? new Date(data.valid_until).toLocaleString() : 'N/A');
        $('#view-stock').text(data.is_unlimited ? 'Unlimited' : `${data.stock_available} / ${data.stock_total}`);
        $('#view-redemption-limit').text(data.redemption_limit || 'Unlimited');
        $('#view-total-redeemed').text(data.total_redeemed);
        $('#view-points-spent').text(data.points_spent);
        $('#view-last-redeemed').text(data.last_redeemed ? new Date(data.last_redeemed).toLocaleString() : 'Never');
        $('#viewRewardModal').modal('show');
    });
}

function editReward(id) {
    $.get(`/admin/gamification/rewards/${id}/edit`, function(data) {
        $('#editRewardForm').attr('action', `/admin/gamification/rewards/${id}`);
        $('#edit-name').val(data.name);
        $('#edit-category').val(data.category);
        $('#edit-points_required').val(data.points_required);
        $('#edit-description').val(data.description);
        $('#edit-valid_from').val(data.valid_from);
        $('#edit-valid_until').val(data.valid_until);
        $('#edit-is_unlimited').prop('checked', data.is_unlimited);
        $('#edit-stock_total').val(data.stock_total);
        $('#edit-redemption_limit').val(data.redemption_limit);
        $('#edit-status').val(data.status);
        
        // Toggle stock fields based on unlimited status
        $('.edit-stock-fields').toggle(!data.is_unlimited);
        
        $('#editRewardModal').modal('show');
    });
}

function deleteReward(id) {
    $('#deleteRewardForm').attr('action', `/admin/gamification/rewards/${id}`);
    $('#deleteRewardModal').modal('show');
}
</script>
@endpush 