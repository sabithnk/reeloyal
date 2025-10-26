@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Announcements</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.announcements.create', $chapter) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Announcement
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $stats['total_announcements'] }}</h3>
                                    <p>Total Announcements</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $stats['published_announcements'] }}</h3>
                                    <p>Published</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $stats['draft_announcements'] }}</h3>
                                    <p>Drafts</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-edit"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $stats['pinned_announcements'] }}</h3>
                                    <p>Pinned</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-thumbtack"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Published By</th>
                                    <th>Published At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($announcements as $announcement)
                                <tr>
                                    <td>
                                        <a href="{{ route('chapters.announcements.show', [$chapter, $announcement]) }}">
                                            {{ $announcement->title }}
                                            @if($announcement->isPinned())
                                                <i class="fas fa-thumbtack text-danger"></i>
                                            @endif
                                        </a>
                                    </td>
                                    <td>{{ $announcement->type }}</td>
                                    <td>
                                        <span class="badge badge-{{ $announcement->isPublished() ? 'success' : 'warning' }}">
                                            {{ $announcement->isPublished() ? 'Published' : 'Draft' }}
                                        </span>
                                    </td>
                                    <td>{{ $announcement->user->name }}</td>
                                    <td>{{ $announcement->published_at ? $announcement->published_at->format('M d, Y H:i') : 'Not published' }}</td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('chapters.announcements.show', [$chapter, $announcement]) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('chapters.announcements.edit', [$chapter, $announcement]) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if(!$announcement->isPinned())
                                            <form action="{{ route('chapters.announcements.destroy', [$chapter, $announcement]) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">No announcements found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $announcements->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 