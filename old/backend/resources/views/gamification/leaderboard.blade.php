@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <!-- Points Leaderboard -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Points Leaderboard</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>User</th>
                                    <th>Points</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($points_leaderboard as $index => $user)
                                    <tr class="{{ $user->id === auth()->id() ? 'table-primary' : '' }}">
                                        <td>
                                            @if($index === 0)
                                                <i class="fas fa-trophy text-warning"></i>
                                            @elseif($index === 1)
                                                <i class="fas fa-trophy text-secondary"></i>
                                            @elseif($index === 2)
                                                <i class="fas fa-trophy text-danger"></i>
                                            @else
                                                {{ $index + 1 }}
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $user->avatar_url }}" 
                                                     alt="{{ $user->name }}" 
                                                     class="rounded-circle me-2"
                                                     style="width: 32px; height: 32px;">
                                                {{ $user->name }}
                                            </div>
                                        </td>
                                        <td>{{ number_format($user->points) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Badges Leaderboard -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Badges Leaderboard</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>User</th>
                                    <th>Badges</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($badges_leaderboard as $index => $user)
                                    <tr class="{{ $user->id === auth()->id() ? 'table-primary' : '' }}">
                                        <td>
                                            @if($index === 0)
                                                <i class="fas fa-trophy text-warning"></i>
                                            @elseif($index === 1)
                                                <i class="fas fa-trophy text-secondary"></i>
                                            @elseif($index === 2)
                                                <i class="fas fa-trophy text-danger"></i>
                                            @else
                                                {{ $index + 1 }}
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $user->avatar_url }}" 
                                                     alt="{{ $user->name }}" 
                                                     class="rounded-circle me-2"
                                                     style="width: 32px; height: 32px;">
                                                {{ $user->name }}
                                            </div>
                                        </td>
                                        <td>{{ $user->badges_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task Completion Leaderboard -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Task Completion Leaderboard</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>User</th>
                                    <th>Completed Tasks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tasks_leaderboard as $index => $user)
                                    <tr class="{{ $user->id === auth()->id() ? 'table-primary' : '' }}">
                                        <td>
                                            @if($index === 0)
                                                <i class="fas fa-trophy text-warning"></i>
                                            @elseif($index === 1)
                                                <i class="fas fa-trophy text-secondary"></i>
                                            @elseif($index === 2)
                                                <i class="fas fa-trophy text-danger"></i>
                                            @else
                                                {{ $index + 1 }}
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $user->avatar_url }}" 
                                                     alt="{{ $user->name }}" 
                                                     class="rounded-circle me-2"
                                                     style="width: 32px; height: 32px;">
                                                {{ $user->name }}
                                            </div>
                                        </td>
                                        <td>{{ $user->completed_tasks_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lucky Draw Wins Leaderboard -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Lucky Draw Wins Leaderboard</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>User</th>
                                    <th>Wins</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lucky_draw_leaderboard as $index => $user)
                                    <tr class="{{ $user->id === auth()->id() ? 'table-primary' : '' }}">
                                        <td>
                                            @if($index === 0)
                                                <i class="fas fa-trophy text-warning"></i>
                                            @elseif($index === 1)
                                                <i class="fas fa-trophy text-secondary"></i>
                                            @elseif($index === 2)
                                                <i class="fas fa-trophy text-danger"></i>
                                            @else
                                                {{ $index + 1 }}
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $user->avatar_url }}" 
                                                     alt="{{ $user->name }}" 
                                                     class="rounded-circle me-2"
                                                     style="width: 32px; height: 32px;">
                                                {{ $user->name }}
                                            </div>
                                        </td>
                                        <td>{{ $user->lucky_draw_wins_count }}</td>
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
@endsection 