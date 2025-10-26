@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <!-- Earned Badges -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Your Badges</h5>
                </div>
                <div class="card-body">
                    @if($earned_badges->isEmpty())
                        <p class="text-muted">You haven't earned any badges yet. Complete tasks to earn badges!</p>
                    @else
                        <div class="row">
                            @foreach($earned_badges as $badge)
                                <div class="col-md-3 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body text-center">
                                            <img src="{{ asset($badge->image_path) }}" 
                                                 alt="{{ $badge->name }}" 
                                                 class="img-fluid mb-3"
                                                 style="max-width: 100px;">
                                            <h5 class="card-title">{{ $badge->name }}</h5>
                                            <p class="card-text">{{ $badge->description }}</p>
                                            <small class="text-muted">
                                                Earned {{ $badge->awarded_at->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Available Badges -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Available Badges</h5>
                </div>
                <div class="card-body">
                    @if($available_badges->isEmpty())
                        <p class="text-muted">No badges available at the moment.</p>
                    @else
                        <div class="row">
                            @foreach($available_badges as $badge)
                                <div class="col-md-3 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body text-center">
                                            <img src="{{ asset($badge->image_path) }}" 
                                                 alt="{{ $badge->name }}" 
                                                 class="img-fluid mb-3"
                                                 style="max-width: 100px; opacity: 0.5;">
                                            <h5 class="card-title">{{ $badge->name }}</h5>
                                            <p class="card-text">{{ $badge->description }}</p>
                                            <div class="progress mb-2">
                                                @php
                                                    $progress = 0;
                                                    switch($badge->criteria_type) {
                                                        case 'tasks':
                                                            $progress = min(100, ($completed_tasks / $badge->threshold) * 100);
                                                            break;
                                                        case 'points':
                                                            $progress = min(100, ($total_points / $badge->threshold) * 100);
                                                            break;
                                                        case 'referrals':
                                                            $progress = min(100, ($total_referrals / $badge->threshold) * 100);
                                                            break;
                                                    }
                                                @endphp
                                                <div class="progress-bar" role="progressbar" style="width: {{ $progress }}%">
                                                    {{ $progress }}%
                                                </div>
                                            </div>
                                            <small class="text-muted">
                                                @switch($badge->criteria_type)
                                                    @case('tasks')
                                                        Complete {{ $badge->threshold }} tasks
                                                        @break
                                                    @case('points')
                                                        Earn {{ $badge->threshold }} points
                                                        @break
                                                    @case('referrals')
                                                        Refer {{ $badge->threshold }} friends
                                                        @break
                                                @endswitch
                                            </small>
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
@endsection 