@extends('layouts.admin')

@section('title', 'Notifications')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Notifications</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" id="markAllReadBtn">
                            <i class="fas fa-check-double"></i> Mark All as Read
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <form id="filterForm" class="form-inline">
                                <div class="form-group mx-sm-3">
                                    <select class="form-control" id="type">
                                        <option value="">All Types</option>
                                        <option value="contribution">Contributions</option>
                                        <option value="member">Members</option>
                                        <option value="event">Events</option>
                                        <option value="committee">Committees</option>
                                        <option value="report">Reports</option>
                                    </select>
                                </div>
                                <div class="form-group mx-sm-3">
                                    <select class="form-control" id="read">
                                        <option value="">All Notifications</option>
                                        <option value="false">Unread</option>
                                        <option value="true">Read</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <button type="reset" class="btn btn-secondary ml-2">Reset</button>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="notificationsTable">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Message</th>
                                    <th>Date</th>
                                    <th>Status</th>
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
    const table = $('#notificationsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.notifications.get-notifications") }}',
            data: function(d) {
                d.type = $('#type').val();
                d.read = $('#read').val();
            }
        },
        columns: [
            { 
                data: 'type',
                name: 'type',
                render: function(data) {
                    const types = {
                        'contribution': 'Contribution',
                        'member': 'Member',
                        'event': 'Event',
                        'committee': 'Committee',
                        'report': 'Report'
                    };
                    return types[data] || data;
                }
            },
            { 
                data: 'data',
                name: 'data',
                render: function(data) {
                    return data.message || '';
                }
            },
            { 
                data: 'created_at',
                name: 'created_at',
                render: function(data) {
                    return moment(data).format('MMM D, YYYY h:mm A');
                }
            },
            { 
                data: 'read_at',
                name: 'read_at',
                render: function(data) {
                    return data ? 
                        '<span class="badge badge-success">Read</span>' : 
                        '<span class="badge badge-warning">Unread</span>';
                }
            },
            {
                data: 'id',
                name: 'actions',
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    let buttons = '';
                    
                    if (!row.read_at) {
                        buttons += `
                            <button type="button" class="btn btn-sm btn-success mark-read" data-id="${data}">
                                <i class="fas fa-check"></i>
                            </button>
                        `;
                    }

                    buttons += `
                        <button type="button" class="btn btn-sm btn-danger delete-notification" data-id="${data}">
                            <i class="fas fa-trash"></i>
                        </button>
                    `;

                    return buttons;
                }
            }
        ],
        order: [[2, 'desc']]
    });

    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });

    $('#markAllReadBtn').click(function() {
        if (confirm('Are you sure you want to mark all notifications as read?')) {
            $.post('{{ route("admin.notifications.mark-all-read") }}', {
                _token: '{{ csrf_token() }}'
            }, function() {
                table.ajax.reload();
            });
        }
    });

    $(document).on('click', '.mark-read', function() {
        const id = $(this).data('id');
        $.post(`{{ url('admin/notifications') }}/${id}/mark-read`, {
            _token: '{{ csrf_token() }}'
        }, function() {
            table.ajax.reload();
        });
    });

    $(document).on('click', '.delete-notification', function() {
        const id = $(this).data('id');
        if (confirm('Are you sure you want to delete this notification?')) {
            $.ajax({
                url: `{{ url('admin/notifications') }}/${id}`,
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function() {
                    table.ajax.reload();
                }
            });
        }
    });
});
</script>
@endpush 