@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Member Details</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.members.edit', [$chapter, $member]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Member
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <img src="{{ $member->user->profile_photo_url }}" alt="{{ $member->user->name }}" class="img-circle img-fluid mb-3" style="max-width: 150px;">
                                    <h4>{{ $member->user->name }}</h4>
                                    <p class="text-muted">{{ $member->role->name }}</p>
                                    <span class="badge badge-{{ $member->status === 'active' ? 'success' : ($member->status === 'pending' ? 'warning' : 'secondary') }}">
                                        {{ ucfirst($member->status) }}
                                    </span>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header">
                                    <h4 class="card-title">Contact Information</h4>
                                </div>
                                <div class="card-body">
                                    <p><i class="fas fa-envelope mr-2"></i> {{ $member->user->email }}</p>
                                    <p><i class="fas fa-phone mr-2"></i> {{ $member->user->phone ?? 'Not provided' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="small-box bg-info">
                                        <div class="inner">
                                            <h3>{{ $stats['total_events'] }}</h3>
                                            <p>Total Events</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="small-box bg-success">
                                        <div class="inner">
                                            <h3>{{ $stats['attendance_rate'] }}%</h3>
                                            <p>Attendance Rate</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Member Information</h4>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th style="width: 200px;">Joined Date</th>
                                            <td>{{ $member->created_at->format('M d, Y') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Last Active</th>
                                            <td>{{ $member->last_active_at ? $member->last_active_at->format('M d, Y H:i') : 'Never' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Role</th>
                                            <td>{{ $member->role->name }}</td>
                                        </tr>
                                        <tr>
                                            <th>Status</th>
                                            <td>
                                                <span class="badge badge-{{ $member->status === 'active' ? 'success' : ($member->status === 'pending' ? 'warning' : 'secondary') }}">
                                                    {{ ucfirst($member->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Notes</th>
                                            <td>{{ $member->notes ?? 'No notes' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header">
                                    <h4 class="card-title">Recent Activity</h4>
                                </div>
                                <div class="card-body">
                                    <div class="timeline">
                                        @forelse($recentActivity as $activity)
                                        <div class="time-label">
                                            <span class="bg-info">{{ $activity->created_at->format('M d') }}</span>
                                        </div>
                                        <div>
                                            <i class="fas fa-{{ $activity->icon }} bg-{{ $activity->color }}"></i>
                                            <div class="timeline-item">
                                                <span class="time">
                                                    <i class="fas fa-clock"></i> {{ $activity->created_at->format('H:i') }}
                                                </span>
                                                <h3 class="timeline-header">{{ $activity->title }}</h3>
                                                <div class="timeline-body">
                                                    {{ $activity->description }}
                                                </div>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="text-center py-3">
                                            <p class="text-muted">No recent activity</p>
                                        </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 