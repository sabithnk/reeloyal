@extends('layouts.app')

@section('title', 'Gamification Dashboard')

@section('content')
<div class="container">
    <div class="row">
        <!-- Statistics Cards -->
        <div class="col-md-3 mb-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Points</h5>
                    <h2 class="card-text">{{ $total_points }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Completed Tasks</h5>
                    <h2 class="card-text">{{ $completed_tasks }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Badges Earned</h5>
                    <h2 class="card-text">{{ $badges_earned }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Lucky Draw Wins</h5>
                    <h2 class="card-text">{{ $lucky_draw_wins }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Active Tasks -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Active Tasks</h5>
                </div>
                <div class="card-body">
                    @if($active_tasks->isEmpty())
                        <p class="text-muted">No active tasks available.</p>
                    @else
                        <div class="list-group">
                            @foreach($active_tasks as $task)
                                <div class="list-group-item">
                                    <h6 class="mb-1">{{ $task->name }}</h6>
                                    <p class="mb-1">{{ $task->description }}</p>
                                    <div class="progress mb-2">
                                        @php
                                            $progress = $task->userProgress ? $task->userProgress->progress : 0;
                                            $percentage = ($progress / $task->target_value) * 100;
                                        @endphp
                                        <div class="progress-bar" role="progressbar" style="width: {{ $percentage }}%">
                                            {{ $progress }}/{{ $task->target_value }}
                                        </div>
                                    </div>
                                    <small class="text-muted">Reward: {{ $task->points }} points</small>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Badges -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Badges</h5>
                </div>
                <div class="card-body">
                    @if($recent_badges->isEmpty())
                        <p class="text-muted">No badges earned yet.</p>
                    @else
                        <div class="row">
                            @foreach($recent_badges as $badge)
                                <div class="col-md-4 mb-3">
                                    <div class="text-center">
                                        <img src="{{ asset($badge->image_path) }}" alt="{{ $badge->name }}" class="img-fluid mb-2" style="max-width: 100px;">
                                        <h6>{{ $badge->name }}</h6>
                                        <small class="text-muted">{{ $badge->awarded_at->diffForHumans() }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Active Lucky Draws -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Active Lucky Draws</h5>
                </div>
                <div class="card-body">
                    @if($active_lucky_draws->isEmpty())
                        <p class="text-muted">No active lucky draws available.</p>
                    @else
                        <div class="row">
                            @foreach($active_lucky_draws as $luckyDraw)
                                <div class="col-md-4 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">{{ $luckyDraw->name }}</h5>
                                            <p class="card-text">{{ $luckyDraw->description }}</p>
                                            <p class="card-text">
                                                <strong>Prize:</strong> {{ $luckyDraw->prize }}<br>
                                                <strong>Ticket Price:</strong> {{ $luckyDraw->ticket_price }} points<br>
                                                <strong>Ends:</strong> {{ $luckyDraw->end_date->diffForHumans() }}
                                            </p>
                                            <button class="btn btn-primary buy-ticket" data-id="{{ $luckyDraw->id }}">
                                                Buy Ticket
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Handle lucky draw ticket purchase
    $('.buy-ticket').click(function() {
        const luckyDrawId = $(this).data('id');
        
        $.ajax({
            url: `/gamification/lucky-draws/${luckyDrawId}/purchase`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                toastr.success('Ticket purchased successfully!');
                // Refresh the page to update the UI
                location.reload();
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON.message || 'Failed to purchase ticket');
            }
        });
    });
});
</script>
@endpush
@endsection 