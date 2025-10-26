@extends('layouts.admin')

@section('title', 'Chapter Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <!-- Chapter Information -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Information</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" onclick="window.location.href='{{ route('admin.chapters.edit', $chapter->id) }}'">
                            <i class="fas fa-edit"></i> Edit Chapter
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            @if($chapter->logo)
                                <img src="{{ asset('storage/' . $chapter->logo) }}" alt="Chapter Logo" class="img-fluid rounded mb-3">
                            @endif
                        </div>
                        <div class="col-md-8">
                            <h4>{{ $chapter->name }}</h4>
                            <p class="text-muted">{{ $chapter->description }}</p>
                            <div class="mt-3">
                                <p><strong>Business:</strong> {{ $chapter->business->name }}</p>
                                <p><strong>Leader:</strong> {{ $chapter->leader->name }}</p>
                                <p><strong>Meeting Location:</strong> {{ $chapter->meeting_location }}</p>
                                <p><strong>Status:</strong> 
                                    <span class="badge {{ $chapter->is_active ? 'badge-success' : 'badge-danger' }}">
                                        {{ $chapter->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    @if($chapter->meeting_schedule)
                    <div class="mt-4">
                        <h5>Meeting Schedule</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <th>Time</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(json_decode($chapter->meeting_schedule) as $schedule)
                                    <tr>
                                        <td>{{ $schedule->day }}</td>
                                        <td>{{ $schedule->time }}</td>
                                        <td>{{ $schedule->type }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Chapter Statistics -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Statistics</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="info-box">
                                <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Members</span>
                                    <span class="info-box-number">{{ $chapter->member_count }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="info-box">
                                <span class="info-box-icon bg-success"><i class="fas fa-calendar"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Events</span>
                                    <span class="info-box-number">{{ $chapter->event_count }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Members List -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Members</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addMemberModal">
                            <i class="fas fa-user-plus"></i> Add Member
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($chapter->members as $member)
                                <tr>
                                    <td>{{ $member->name }}</td>
                                    <td>{{ $member->email }}</td>
                                    <td>
                                        <span class="badge badge-info">{{ $member->pivot->role }}</span>
                                    </td>
                                    <td>{{ $member->pivot->joined_at->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge {{ $member->pivot->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                            {{ ucfirst($member->pivot->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-info" onclick="updateMemberRole({{ $member->id }})">
                                                <i class="fas fa-user-cog"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="removeMember({{ $member->id }})">
                                                <i class="fas fa-user-minus"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" role="dialog" aria-labelledby="addMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMemberModalLabel">Add New Member</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="addMemberForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="userId">Select User</label>
                        <select class="form-control" id="userId" name="user_id" required>
                            <option value="">Select User</option>
                            <!-- Users will be populated dynamically -->
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="memberRole">Role</label>
                        <select class="form-control" id="memberRole" name="role" required>
                            <option value="member">Member</option>
                            <option value="leader">Leader</option>
                            <option value="assistant">Assistant</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Member Role Modal -->
<div class="modal fade" id="updateRoleModal" tabindex="-1" role="dialog" aria-labelledby="updateRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="updateRoleModalLabel">Update Member Role</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="updateRoleForm">
                <div class="modal-body">
                    <input type="hidden" id="updateMemberId" name="user_id">
                    <div class="form-group">
                        <label for="updateRole">Role</label>
                        <select class="form-control" id="updateRole" name="role" required>
                            <option value="member">Member</option>
                            <option value="leader">Leader</option>
                            <option value="assistant">Assistant</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Role</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Initialize member management functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Load available users for member selection
        loadAvailableUsers();

        // Add member form submission
        document.getElementById('addMemberForm').addEventListener('submit', function(e) {
            e.preventDefault();
            addMember();
        });

        // Update role form submission
        document.getElementById('updateRoleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            updateMemberRole();
        });
    });

    function loadAvailableUsers() {
        // Fetch available users from the API
        fetch('/api/users/available')
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('userId');
                data.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name;
                    select.appendChild(option);
                });
            })
            .catch(error => console.error('Error loading users:', error));
    }

    function addMember() {
        const formData = new FormData(document.getElementById('addMemberForm'));
        
        fetch(`/api/chapters/{{ $chapter->id }}/members`, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess(data.message);
                $('#addMemberModal').modal('hide');
                location.reload();
            } else {
                showError(data.message);
            }
        })
        .catch(error => {
            console.error('Error adding member:', error);
            showError('Error adding member');
        });
    }

    function updateMemberRole(memberId) {
        document.getElementById('updateMemberId').value = memberId;
        $('#updateRoleModal').modal('show');
    }

    function updateMemberRole() {
        const formData = new FormData(document.getElementById('updateRoleForm'));
        
        fetch(`/api/chapters/{{ $chapter->id }}/members/role`, {
            method: 'PUT',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess(data.message);
                $('#updateRoleModal').modal('hide');
                location.reload();
            } else {
                showError(data.message);
            }
        })
        .catch(error => {
            console.error('Error updating member role:', error);
            showError('Error updating member role');
        });
    }

    function removeMember(memberId) {
        if (!confirm('Are you sure you want to remove this member?')) return;

        fetch(`/api/chapters/{{ $chapter->id }}/members`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: memberId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess(data.message);
                location.reload();
            } else {
                showError(data.message);
            }
        })
        .catch(error => {
            console.error('Error removing member:', error);
            showError('Error removing member');
        });
    }
</script>
@endpush

@push('styles')
<style>
    .info-box {
        display: flex;
        min-height: 90px;
        background: #fff;
        width: 100%;
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
        border-radius: 0.25rem;
        margin-bottom: 1rem;
    }

    .info-box-icon {
        border-radius: 0.25rem 0 0 0.25rem;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        color: #fff;
    }

    .info-box-content {
        display: flex;
        flex-direction: column;
        justify-content: center;
        line-height: 1.8;
        flex: 1;
        padding: 0 10px;
    }

    .info-box-text {
        display: block;
        font-size: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .info-box-number {
        display: block;
        font-weight: 700;
    }
</style>
@endpush 