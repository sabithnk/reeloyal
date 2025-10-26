@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $chapter->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.edit', $chapter) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Chapter
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="small-box bg-info">
                                        <div class="inner">
                                            <h3>{{ $stats['total_members'] }}</h3>
                                            <p>Total Members</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-users"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small-box bg-success">
                                        <div class="inner">
                                            <h3>{{ $stats['active_members'] }}</h3>
                                            <p>Active Members</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-user-check"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small-box bg-warning">
                                        <div class="inner">
                                            <h3>{{ $stats['total_events'] }}</h3>
                                            <p>Total Events</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small-box bg-danger">
                                        <div class="inner">
                                            <h3>{{ $stats['upcoming_events'] }}</h3>
                                            <p>Upcoming Events</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Chapter Details</h4>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th style="width: 200px;">Name</th>
                                            <td>{{ $chapter->name }}</td>
                                        </tr>
                                        <tr>
                                            <th>Type</th>
                                            <td>{{ $chapter->type }}</td>
                                        </tr>
                                        <tr>
                                            <th>Status</th>
                                            <td>
                                                <span class="badge badge-{{ $chapter->status === 'active' ? 'success' : 'secondary' }}">
                                                    {{ ucfirst($chapter->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Description</th>
                                            <td>{{ $chapter->description }}</td>
                                        </tr>
                                        <tr>
                                            <th>Created</th>
                                            <td>{{ $chapter->created_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Last Updated</th>
                                            <td>{{ $chapter->updated_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Quick Actions</h4>
                                </div>
                                <div class="card-body">
                                    <div class="list-group">
                                        <a href="{{ route('chapters.members.index', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-users"></i> Manage Members
                                        </a>
                                        <a href="{{ route('chapters.events.index', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-calendar"></i> Manage Events
                                        </a>
                                        <a href="{{ route('chapters.announcements.index', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-bullhorn"></i> Manage Announcements
                                        </a>
                                        <a href="{{ route('chapters.documents.index', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-file"></i> Manage Documents
                                        </a>
                                        <a href="{{ route('chapters.group-chats.index', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-comments"></i> Manage Group Chats
                                        </a>
                                        <a href="{{ route('chapters.statistics', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-chart-bar"></i> View Statistics
                                        </a>
                                        <a href="{{ route('chapters.settings', $chapter) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-cog"></i> Chapter Settings
                                        </a>
                                    </div>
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