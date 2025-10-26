@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Events</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.events.create', $chapter) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Event
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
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
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $stats['upcoming_events'] }}</h3>
                                    <p>Upcoming Events</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $stats['completed_events'] }}</h3>
                                    <p>Completed Events</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $stats['cancelled_events'] }}</h3>
                                    <p>Cancelled Events</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-times-circle"></i>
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
                                    <th>Date & Time</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Attendance</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($events as $event)
                                <tr>
                                    <td>
                                        <a href="{{ route('chapters.events.show', [$chapter, $event]) }}">
                                            {{ $event->title }}
                                        </a>
                                    </td>
                                    <td>{{ $event->type }}</td>
                                    <td>
                                        {{ $event->start_date->format('M d, Y') }}
                                        <br>
                                        <small>{{ $event->start_time->format('h:i A') }} - {{ $event->end_time->format('h:i A') }}</small>
                                    </td>
                                    <td>
                                        {{ $event->location }}
                                        @if($event->is_online)
                                            <span class="badge badge-info">Online</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $event->status === 'upcoming' ? 'success' : ($event->status === 'completed' ? 'info' : 'danger') }}">
                                            {{ ucfirst($event->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $event->attendance_count }}/{{ $event->total_members }}
                                        ({{ number_format(($event->attendance_count / $event->total_members) * 100, 1) }}%)
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('chapters.events.show', [$chapter, $event]) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if($event->status === 'upcoming')
                                            <a href="{{ route('chapters.events.edit', [$chapter, $event]) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('chapters.events.destroy', [$chapter, $event]) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this event?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">No events found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $events->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 