@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Leaderboard Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createLeaderboardModal">
            <i class="fas fa-plus"></i> Create Leaderboard
        </button>
    </div>

    <!-- Active Leaderboards -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Active Leaderboards</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="activeLeaderboardsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Period</th>
                            <th>Participants</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeLeaderboards as $leaderboard)
                        <tr>
                            <td>{{ $leaderboard->name }}</td>
                            <td>{{ ucfirst($leaderboard->type) }}</td>
                            <td>{{ $leaderboard->period }}</td>
                            <td>{{ $leaderboard->participants_count }}</td>
                            <td>
                                <span class="badge bg-{{ $leaderboard->status_color }}">
                                    {{ $leaderboard->status }}
                                </span>
                            </td>
                            <td>{{ $leaderboard->last_updated_at->diffForHumans() }}</td>
                            <td>
                                <button type="button" 
                                        class="btn btn-info btn-sm" 
                                        onclick="viewLeaderboard({{ $leaderboard->id }})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button type="button" 
                                        class="btn btn-warning btn-sm" 
                                        onclick="editLeaderboard({{ $leaderboard->id }})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button type="button" 
                                        class="btn btn-danger btn-sm" 
                                        onclick="deleteLeaderboard({{ $leaderboard->id }})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Leaderboard Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Leaderboards</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalLeaderboards }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-trophy fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Participants</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeParticipants }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Average Participation</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $averageParticipation }}%</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Rewards Distributed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $rewardsDistributed }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-gift fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Leaderboard Modal -->
<div class="modal fade" id="createLeaderboardModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.gamification.leaderboard.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create New Leaderboard</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Leaderboard Name</label>
                        <input type="text" 
                               class="form-control @error('name') is-invalid @enderror" 
                               id="name" 
                               name="name" 
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="type" class="form-label">Leaderboard Type</label>
                        <select class="form-select @error('type') is-invalid @enderror" 
                                id="type" 
                                name="type" 
                                required>
                            <option value="">Select a type...</option>
                            <option value="points">Points</option>
                            <option value="tasks">Tasks Completed</option>
                            <option value="badges">Badges Earned</option>
                            <option value="referrals">Referrals</option>
                            <option value="custom">Custom</option>
                        </select>
                        @error('type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="period" class="form-label">Period</label>
                        <select class="form-select @error('period') is-invalid @enderror" 
                                id="period" 
                                name="period" 
                                required>
                            <option value="">Select a period...</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="all-time">All Time</option>
                        </select>
                        @error('period')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="min_participants" class="form-label">Minimum Participants</label>
                        <input type="number" 
                               class="form-control @error('min_participants') is-invalid @enderror" 
                               id="min_participants" 
                               name="min_participants" 
                               min="1" 
                               required>
                        @error('min_participants')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="rewards" class="form-label">Rewards</label>
                        <div id="rewardsContainer">
                            <div class="reward-item mb-2">
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control" 
                                           name="reward_ranks[]" 
                                           placeholder="Rank" 
                                           min="1" 
                                           required>
                                    <input type="number" 
                                           class="form-control" 
                                           name="reward_points[]" 
                                           placeholder="Points" 
                                           min="0" 
                                           required>
                                    <button type="button" 
                                            class="btn btn-outline-danger" 
                                            onclick="removeReward(this)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="button" 
                                class="btn btn-outline-primary btn-sm mt-2" 
                                onclick="addReward()">
                            <i class="fas fa-plus"></i> Add Reward
                        </button>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" 
                                  name="description" 
                                  rows="3"></textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Leaderboard</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Leaderboard Modal -->
<div class="modal fade" id="viewLeaderboardModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Leaderboard Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="leaderboardTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>User</th>
                                <th>Score</th>
                                <th>Change</th>
                            </tr>
                        </thead>
                        <tbody id="leaderboardBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" onclick="exportLeaderboard()">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#activeLeaderboardsTable').DataTable({
        order: [[5, 'desc']]
    });
});

// Add reward field
function addReward() {
    const container = $('#rewardsContainer');
    const rewardHtml = `
        <div class="reward-item mb-2">
            <div class="input-group">
                <input type="number" 
                       class="form-control" 
                       name="reward_ranks[]" 
                       placeholder="Rank" 
                       min="1" 
                       required>
                <input type="number" 
                       class="form-control" 
                       name="reward_points[]" 
                       placeholder="Points" 
                       min="0" 
                       required>
                <button type="button" 
                        class="btn btn-outline-danger" 
                        onclick="removeReward(this)">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    `;
    container.append(rewardHtml);
}

// Remove reward field
function removeReward(button) {
    $(button).closest('.reward-item').remove();
}

// View leaderboard
function viewLeaderboard(leaderboardId) {
    $.get(`/admin/gamification/leaderboard/${leaderboardId}`, function(data) {
        const tbody = $('#leaderboardBody');
        tbody.empty();
        
        data.entries.forEach((entry, index) => {
            const changeClass = entry.change > 0 ? 'text-success' : 
                              entry.change < 0 ? 'text-danger' : '';
            const changeIcon = entry.change > 0 ? 'fa-arrow-up' : 
                             entry.change < 0 ? 'fa-arrow-down' : '';
            
            tbody.append(`
                <tr>
                    <td>${index + 1}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${entry.user.avatar}" class="rounded-circle me-2" width="32" height="32">
                            <div>
                                <div class="fw-bold">${entry.user.name}</div>
                                <div class="small text-muted">${entry.user.email}</div>
                            </div>
                        </div>
                    </td>
                    <td>${entry.score.toLocaleString()}</td>
                    <td class="${changeClass}">
                        <i class="fas ${changeIcon}"></i>
                        ${Math.abs(entry.change)}
                    </td>
                </tr>
            `);
        });
        
        $('#viewLeaderboardModal').modal('show');
    });
}

// Edit leaderboard
function editLeaderboard(leaderboardId) {
    // Implement edit functionality
}

// Delete leaderboard
function deleteLeaderboard(leaderboardId) {
    if (confirm('Are you sure you want to delete this leaderboard? This action cannot be undone.')) {
        $.ajax({
            url: `/admin/gamification/leaderboard/${leaderboardId}`,
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to delete leaderboard: ' + response.message);
                }
            }
        });
    }
}

// Export leaderboard
function exportLeaderboard() {
    const leaderboardId = $('#viewLeaderboardModal').data('leaderboard-id');
    window.location.href = `/admin/gamification/leaderboard/${leaderboardId}/export`;
}
</script>
@endpush
@endsection 