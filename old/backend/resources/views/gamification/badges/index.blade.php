@extends('layouts.app')

@section('title', 'Badges')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Your Badges</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @forelse($badges as $userBadge)
                            <div class="col-md-4 col-lg-3 mb-4">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <img src="{{ asset($userBadge->badge->image) }}" 
                                             alt="{{ $userBadge->badge->name }}"
                                             class="img-fluid mb-3"
                                             style="max-height: 96px;">
                                        
                                        <h5 class="card-title">{{ $userBadge->badge->name }}</h5>
                                        <p class="card-text">{{ $userBadge->badge->description }}</p>
                                        
                                        <div class="mt-3">
                                            <span class="badge bg-primary">
                                                {{ $userBadge->badge->points }} Points
                                            </span>
                                        </div>
                                        
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                Earned {{ $userBadge->earned_at->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">You haven't earned any badges yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 