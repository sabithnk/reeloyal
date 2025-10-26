@extends('admin.layouts.app')

@section('title', 'Gamification Dashboard')

@section('admin-content')
<div class="container-fluid">
    <div class="row">
        <!-- Statistics Cards -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Tasks</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $total_tasks ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tasks fa-2x text-gray-300"></i>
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
                                Total Badges</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $total_badges ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-award fa-2x text-gray-300"></i>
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
                                Active Lucky Draws</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $active_lucky_draws ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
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
                                Total Points Awarded</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($total_points_awarded ?? 0) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="activityFilter" data-bs-toggle="dropdown">
                            Filter
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" data-filter="all">All</a></li>
                            <li><a class="dropdown-item" href="#" data-filter="tasks">Tasks</a></li>
                            <li><a class="dropdown-item" href="#" data-filter="badges">Badges</a></li>
                            <li><a class="dropdown-item" href="#" data-filter="lucky_draws">Lucky Draws</a></li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="activityTable">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Activity</th>
                                    <th>Details</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(isset($recent_activities) && count($recent_activities) > 0)
                                    @foreach($recent_activities as $activity)
                                        <tr data-type="{{ $activity->type ?? 'unknown' }}">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ $activity->user->avatar_url ?? asset('images/default-avatar.png') }}" 
                                                         alt="{{ $activity->user->name ?? 'User' }}" 
                                                         class="rounded-circle me-2"
                                                         style="width: 32px; height: 32px;">
                                                    {{ $activity->user->name ?? 'Unknown User' }}
                                                </div>
                                            </td>
                                            <td>{{ $activity->type ?? 'Unknown' }}</td>
                                            <td>{{ $activity->details ?? 'No details' }}</td>
                                            <td>{{ isset($activity->created_at) ? $activity->created_at->diffForHumans() : 'Unknown' }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center">No recent activities found.</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('admin.gamification.tasks.create') }}" class="btn btn-primary btn-block">
                                <i class="fas fa-plus"></i> Create Task
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('admin.gamification.badges.create') }}" class="btn btn-success btn-block">
                                <i class="fas fa-plus"></i> Create Badge
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('admin.gamification.lucky-draws.create') }}" class="btn btn-info btn-block">
                                <i class="fas fa-plus"></i> Create Lucky Draw
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('admin.gamification.settings') }}" class="btn btn-secondary btn-block">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#activityTable').DataTable({
        order: [[3, 'desc']],
        pageLength: 10
    });

    // Activity filter
    $('.dropdown-item[data-filter]').click(function(e) {
        e.preventDefault();
        const filter = $(this).data('filter');
        
        if (filter === 'all') {
            $('#activityTable tbody tr').show();
        } else {
            $('#activityTable tbody tr').hide();
            $(`#activityTable tbody tr[data-type="${filter}"]`).show();
        }
    });
});
</script>
@endpush
@endsection 