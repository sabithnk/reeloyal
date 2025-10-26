@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $event->title }}</h3>
                    <div class="card-tools">
                        @if($event->status === 'upcoming')
                        <a href="{{ route('chapters.events.edit', [$chapter, $event]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Event
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="small-box bg-info">
                                        <div class="inner">
                                            <h3>{{ $stats['total_attendance'] }}</h3>
                                            <p>Total Attendance</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-users"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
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
                                <div class="col-md-4">
                                    <div class="small-box bg-warning">
                                        <div class="inner">
                                            <h3>{{ $stats['networking_activities'] }}</h3>
                                            <p>Networking Activities</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fas fa-handshake"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Event Details</h4>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th style="width: 200px;">Type</th>
                                            <td>{{ $event->type }}</td>
                                        </tr>
                                        <tr>
                                            <th>Date & Time</th>
                                            <td>
                                                {{ $event->start_date->format('M d, Y') }}
                                                <br>
                                                <small>{{ $event->start_time->format('h:i A') }} - {{ $event->end_time->format('h:i A') }}</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Location</th>
                                            <td>
                                                {{ $event->location }}
                                                @if($event->is_online)
                                                    <span class="badge badge-info">Online</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Status</th>
                                            <td>
                                                <span class="badge badge-{{ $event->status === 'upcoming' ? 'success' : ($event->status === 'completed' ? 'info' : 'danger') }}">
                                                    {{ ucfirst($event->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Description</th>
                                            <td>{{ $event->description }}</td>
                                        </tr>
                                        <tr>
                                            <th>Agenda</th>
                                            <td>{{ $event->agenda }}</td>
                                        </tr>
                                        <tr>
                                            <th>Maximum Participants</th>
                                            <td>{{ $event->max_participants ?: 'No limit' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Visibility</th>
                                            <td>
                                                <span class="badge badge-{{ $event->is_public ? 'success' : 'secondary' }}">
                                                    {{ $event->is_public ? 'Public' : 'Private' }}
                                                </span>
                                            </td>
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
                                        <a href="{{ route('chapters.events.attendance', [$chapter, $event]) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-clipboard-check"></i> Manage Attendance
                                        </a>
                                        <a href="{{ route('chapters.events.networking', [$chapter, $event]) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-handshake"></i> View Networking Activities
                                        </a>
                                        @if($event->status === 'upcoming')
                                        <form action="{{ route('chapters.events.destroy', [$chapter, $event]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="list-group-item list-group-item-action text-danger" onclick="return confirm('Are you sure you want to delete this event?')">
                                                <i class="fas fa-trash"></i> Delete Event
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header">
                                    <h4 class="card-title">Attendance Summary</h4>
                                </div>
                                <div class="card-body">
                                    <div class="chart">
                                        <canvas id="attendanceChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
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

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    $(document).ready(function() {
        // Initialize attendance chart
        var ctx = document.getElementById('attendanceChart').getContext('2d');
        var attendanceChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Pending'],
                datasets: [{
                    data: [
                        {{ $stats['present_count'] }},
                        {{ $stats['absent_count'] }},
                        {{ $stats['pending_count'] }}
                    ],
                    backgroundColor: ['#28a745', '#dc3545', '#ffc107']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    });
</script>
@endpush 