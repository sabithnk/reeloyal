@extends('layouts.admin')

@section('title', 'Activity Logs')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Activity Logs</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" id="exportBtn">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <form id="filterForm" class="form-inline">
                                <div class="form-group mx-sm-3">
                                    <input type="text" class="form-control" id="search" placeholder="Search...">
                                </div>
                                <div class="form-group mx-sm-3">
                                    <select class="form-control" id="event">
                                        <option value="">All Events</option>
                                        <option value="created">Created</option>
                                        <option value="updated">Updated</option>
                                        <option value="deleted">Deleted</option>
                                    </select>
                                </div>
                                <div class="form-group mx-sm-3">
                                    <input type="date" class="form-control" id="date_from" placeholder="From Date">
                                </div>
                                <div class="form-group mx-sm-3">
                                    <input type="date" class="form-control" id="date_to" placeholder="To Date">
                                </div>
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <button type="reset" class="btn btn-secondary ml-2">Reset</button>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="activityLogsTable">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Description</th>
                                    <th>Subject</th>
                                    <th>Causer</th>
                                    <th>IP Address</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    const table = $('#activityLogsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.activity-logs.get-activity-logs") }}',
            data: function(d) {
                d.search = $('#search').val();
                d.event = $('#event').val();
                d.date_from = $('#date_from').val();
                d.date_to = $('#date_to').val();
            }
        },
        columns: [
            { data: 'event', name: 'event' },
            { data: 'description', name: 'description' },
            { 
                data: 'subject',
                name: 'subject',
                render: function(data) {
                    return data ? `${data.type} #${data.id}` : '-';
                }
            },
            { 
                data: 'causer',
                name: 'causer',
                render: function(data) {
                    return data ? data.name : '-';
                }
            },
            { data: 'ip_address', name: 'ip_address' },
            { 
                data: 'created_at',
                name: 'created_at',
                render: function(data) {
                    return moment(data).format('MMM D, YYYY h:mm A');
                }
            },
            {
                data: 'id',
                name: 'actions',
                orderable: false,
                searchable: false,
                render: function(data) {
                    return `
                        <a href="{{ url('admin/activity-logs') }}/${data}" class="btn btn-sm btn-info">
                            <i class="fas fa-eye"></i>
                        </a>
                    `;
                }
            }
        ],
        order: [[5, 'desc']]
    });

    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });

    $('#exportBtn').click(function() {
        const params = new URLSearchParams({
            search: $('#search').val(),
            event: $('#event').val(),
            date_from: $('#date_from').val(),
            date_to: $('#date_to').val()
        });

        window.location.href = `{{ route('admin.activity-logs.export') }}?${params.toString()}`;
    });
});
</script>
@endpush 