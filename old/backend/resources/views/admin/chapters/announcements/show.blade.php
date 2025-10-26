@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $announcement->title }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.announcements.edit', [$chapter, $announcement]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Announcement
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="mb-4">
                                        <span class="badge badge-{{ $announcement->isPublished() ? 'success' : 'warning' }} mr-2">
                                            {{ $announcement->isPublished() ? 'Published' : 'Draft' }}
                                        </span>
                                        <span class="badge badge-info mr-2">{{ $announcement->type }}</span>
                                        @if($announcement->isPinned())
                                            <span class="badge badge-danger">
                                                <i class="fas fa-thumbtack"></i> Pinned
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mb-4">
                                        <h5>Content</h5>
                                        <div class="announcement-content">
                                            {!! $announcement->content !!}
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <h5>Details</h5>
                                        <table class="table table-bordered">
                                            <tr>
                                                <th style="width: 200px;">Created By</th>
                                                <td>{{ $announcement->user->name }}</td>
                                            </tr>
                                            <tr>
                                                <th>Created At</th>
                                                <td>{{ $announcement->created_at->format('M d, Y H:i') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Published At</th>
                                                <td>{{ $announcement->published_at ? $announcement->published_at->format('M d, Y H:i') : 'Not published' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Last Updated</th>
                                                <td>{{ $announcement->updated_at->format('M d, Y H:i') }}</td>
                                            </tr>
                                        </table>
                                    </div>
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
                                        @if(!$announcement->isPublished())
                                        <form action="{{ route('chapters.announcements.publish', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-check-circle"></i> Publish Announcement
                                            </button>
                                        </form>
                                        @else
                                        <form action="{{ route('chapters.announcements.unpublish', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-times-circle"></i> Unpublish Announcement
                                            </button>
                                        </form>
                                        @endif

                                        @if(!$announcement->isPinned())
                                        <form action="{{ route('chapters.announcements.pin', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-thumbtack"></i> Pin Announcement
                                            </button>
                                        </form>
                                        @else
                                        <form action="{{ route('chapters.announcements.unpin', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-thumbtack"></i> Unpin Announcement
                                            </button>
                                        </form>
                                        @endif

                                        @if(!$announcement->isPinned())
                                        <form action="{{ route('chapters.announcements.destroy', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="list-group-item list-group-item-action text-danger" onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                <i class="fas fa-trash"></i> Delete Announcement
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header">
                                    <h4 class="card-title">Audit Log</h4>
                                </div>
                                <div class="card-body">
                                    <div class="timeline">
                                        @forelse($auditLogs as $log)
                                        <div class="time-label">
                                            <span class="bg-info">{{ $log->created_at->format('M d') }}</span>
                                        </div>
                                        <div>
                                            <i class="fas fa-{{ $log->action_icon }} bg-{{ $log->action_color }}"></i>
                                            <div class="timeline-item">
                                                <span class="time">
                                                    <i class="fas fa-clock"></i> {{ $log->created_at->format('H:i') }}
                                                </span>
                                                <h3 class="timeline-header">{{ $log->action }}</h3>
                                                <div class="timeline-body">
                                                    {{ $log->description }}
                                                </div>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="text-center py-3">
                                            <p class="text-muted">No audit logs found</p>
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

@push('styles')
<style>
    .announcement-content {
        padding: 1rem;
        background-color: #f8f9fa;
        border-radius: 0.25rem;
    }
</style>
@endpush 