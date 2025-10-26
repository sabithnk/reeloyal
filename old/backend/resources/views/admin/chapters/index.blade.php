@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapters</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Chapter
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $stats['total_chapters'] }}</h3>
                                    <p>Total Chapters</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-building"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $stats['active_chapters'] }}</h3>
                                    <p>Active Chapters</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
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
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $stats['upcoming_events'] }}</h3>
                                    <p>Upcoming Events</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-calendar"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Members</th>
                                    <th>Events</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($chapters as $chapter)
                                <tr>
                                    <td>
                                        <a href="{{ route('chapters.show', $chapter) }}">
                                            {{ $chapter->name }}
                                        </a>
                                    </td>
                                    <td>{{ $chapter->type }}</td>
                                    <td>{{ $chapter->members_count }}</td>
                                    <td>{{ $chapter->events_count }}</td>
                                    <td>
                                        <span class="badge badge-{{ $chapter->status === 'active' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($chapter->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $chapter->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('chapters.show', $chapter) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('chapters.edit', $chapter) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if($chapter->status === 'active')
                                            <form action="{{ route('chapters.archive', $chapter) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Are you sure you want to archive this chapter?')">
                                                    <i class="fas fa-archive"></i>
                                                </button>
                                            </form>
                                            @else
                                            <form action="{{ route('chapters.restore', $chapter) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-trash-restore"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">No chapters found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $chapters->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 