@extends('layouts.admin')

@section('title', 'Members Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Members Management</h1>
        <div>
            <a href="{{ route('admin.members.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Member
            </a>
            <button type="button" class="btn btn-success" id="exportBtn">
                <i class="fas fa-file-export"></i> Export
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form id="filterForm" class="row g-3">
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="membership_type" class="form-label">Membership Type</label>
                    <select class="form-select" id="membership_type" name="membership_type">
                        <option value="">All</option>
                        <option value="regular">Regular</option>
                        <option value="premium">Premium</option>
                        <option value="lifetime">Lifetime</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="is_verified" class="form-label">Verification Status</label>
                    <select class="form-select" id="is_verified" name="is_verified">
                        <option value="">All</option>
                        <option value="1">Verified</option>
                        <option value="0">Unverified</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="Search members...">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>
                                <a href="#" class="sort-link" data-field="id">
                                    ID
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="first_name">
                                    Name
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="email">
                                    Email
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="status">
                                    Status
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="membership_type">
                                    Membership
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="total_contributions">
                                    Total Contributions
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>
                                <a href="#" class="sort-link" data-field="created_at">
                                    Joined Date
                                    <i class="fas fa-sort"></i>
                                </a>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="membersTableBody">
                        <!-- Data will be loaded dynamically -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-4">
                <div class="text-muted">
                    Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRecords">0</span> entries
                </div>
                <nav aria-label="Page navigation">
                    <ul class="pagination mb-0" id="pagination">
                        <!-- Pagination will be loaded dynamically -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Member Details Modal -->
<div class="modal fade" id="memberDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Member Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img id="memberPhoto" src="" alt="Profile Photo" class="img-fluid rounded-circle mb-3" style="max-width: 150px;">
                        <h4 id="memberName" class="mb-2"></h4>
                        <p id="memberEmail" class="text-muted"></p>
                        <div class="d-flex justify-content-center gap-2">
                            <span id="memberStatus" class="badge"></span>
                            <span id="memberType" class="badge"></span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Phone:</strong> <span id="memberPhone"></span></p>
                                <p><strong>Address:</strong> <span id="memberAddress"></span></p>
                                <p><strong>City:</strong> <span id="memberCity"></span></p>
                                <p><strong>State:</strong> <span id="memberState"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Country:</strong> <span id="memberCountry"></span></p>
                                <p><strong>Postal Code:</strong> <span id="memberPostalCode"></span></p>
                                <p><strong>Date of Birth:</strong> <span id="memberDob"></span></p>
                                <p><strong>Gender:</strong> <span id="memberGender"></span></p>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Occupation:</strong> <span id="memberOccupation"></span></p>
                                <p><strong>Employer:</strong> <span id="memberEmployer"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Membership Start:</strong> <span id="memberStartDate"></span></p>
                                <p><strong>Membership End:</strong> <span id="memberEndDate"></span></p>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-12">
                                <h6>Bio</h6>
                                <p id="memberBio" class="text-muted"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="editMemberBtn" class="btn btn-primary">Edit Member</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    let currentPage = 1;
    let sortField = 'created_at';
    let sortDirection = 'desc';
    let filters = {};

    // Load members
    function loadMembers(page = 1) {
        const params = new URLSearchParams({
            page,
            sort_field: sortField,
            sort_direction: sortDirection,
            ...filters
        });

        $.get(`{{ route('admin.members.get-members') }}?${params}`)
            .done(function(response) {
                updateTable(response.data);
                updatePagination(response);
            })
            .fail(function(error) {
                console.error('Error loading members:', error);
                toastr.error('Failed to load members');
            });
    }

    // Update table with member data
    function updateTable(members) {
        const tbody = $('#membersTableBody');
        tbody.empty();

        members.forEach(member => {
            const row = `
                <tr>
                    <td>${member.id}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${member.profile_photo_url}" alt="${member.full_name}" class="rounded-circle me-2" style="width: 32px; height: 32px;">
                            ${member.full_name}
                        </div>
                    </td>
                    <td>${member.email}</td>
                    <td>
                        <span class="badge bg-${getStatusColor(member.status)}">
                            ${member.status}
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-${getMembershipColor(member.membership_type)}">
                            ${member.membership_type}
                        </span>
                    </td>
                    <td>$${member.total_contributions}</td>
                    <td>${formatDate(member.created_at)}</td>
                    <td>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-info" onclick="showMemberDetails(${member.id})">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="{{ route('admin.members.edit', '') }}/${member.id}" class="btn btn-sm btn-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteMember(${member.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            tbody.append(row);
        });
    }

    // Update pagination
    function updatePagination(response) {
        const pagination = $('#pagination');
        pagination.empty();

        // Update showing entries
        $('#showingStart').text(response.from || 0);
        $('#showingEnd').text(response.to || 0);
        $('#totalRecords').text(response.total || 0);

        // Previous button
        pagination.append(`
            <li class="page-item ${response.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${response.current_page - 1}">Previous</a>
            </li>
        `);

        // Page numbers
        for (let i = 1; i <= response.last_page; i++) {
            pagination.append(`
                <li class="page-item ${response.current_page === i ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>
            `);
        }

        // Next button
        pagination.append(`
            <li class="page-item ${response.current_page === response.last_page ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${response.current_page + 1}">Next</a>
            </li>
        `);
    }

    // Handle pagination clicks
    $('#pagination').on('click', '.page-link', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page) {
            currentPage = page;
            loadMembers(page);
        }
    });

    // Handle sort clicks
    $('.sort-link').on('click', function(e) {
        e.preventDefault();
        const field = $(this).data('field');
        
        if (sortField === field) {
            sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            sortField = field;
            sortDirection = 'asc';
        }

        loadMembers(currentPage);
    });

    // Handle filter form submission
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        filters = {
            status: $('#status').val(),
            membership_type: $('#membership_type').val(),
            is_verified: $('#is_verified').val(),
            search: $('#search').val()
        };
        currentPage = 1;
        loadMembers();
    });

    // Handle filter reset
    $('#filterForm').on('reset', function() {
        filters = {};
        currentPage = 1;
        loadMembers();
    });

    // Export members
    $('#exportBtn').on('click', function() {
        window.location.href = "{{ route('admin.members.export') }}";
    });

    // Helper functions
    function getStatusColor(status) {
        const colors = {
            active: 'success',
            inactive: 'danger',
            pending: 'warning'
        };
        return colors[status] || 'secondary';
    }

    function getMembershipColor(type) {
        const colors = {
            regular: 'info',
            premium: 'warning',
            lifetime: 'success'
        };
        return colors[type] || 'secondary';
    }

    function formatDate(date) {
        return new Date(date).toLocaleDateString();
    }

    // Show member details
    window.showMemberDetails = function(memberId) {
        $.get(`{{ route('admin.members.show', '') }}/${memberId}`)
            .done(function(response) {
                const member = response.member;
                
                // Update modal content
                $('#memberPhoto').attr('src', member.profile_photo_url);
                $('#memberName').text(member.full_name);
                $('#memberEmail').text(member.email);
                $('#memberStatus').text(member.status).removeClass().addClass(`badge bg-${getStatusColor(member.status)}`);
                $('#memberType').text(member.membership_type).removeClass().addClass(`badge bg-${getMembershipColor(member.membership_type)}`);
                
                $('#memberPhone').text(member.phone || 'N/A');
                $('#memberAddress').text(member.address || 'N/A');
                $('#memberCity').text(member.city || 'N/A');
                $('#memberState').text(member.state || 'N/A');
                $('#memberCountry').text(member.country || 'N/A');
                $('#memberPostalCode').text(member.postal_code || 'N/A');
                $('#memberDob').text(member.date_of_birth ? formatDate(member.date_of_birth) : 'N/A');
                $('#memberGender').text(member.gender ? member.gender.charAt(0).toUpperCase() + member.gender.slice(1) : 'N/A');
                
                $('#memberOccupation').text(member.occupation || 'N/A');
                $('#memberEmployer').text(member.employer || 'N/A');
                $('#memberStartDate').text(formatDate(member.membership_start_date));
                $('#memberEndDate').text(member.membership_end_date ? formatDate(member.membership_end_date) : 'N/A');
                
                $('#memberBio').text(member.bio || 'No bio available');
                
                // Update edit button link
                $('#editMemberBtn').attr('href', `{{ route('admin.members.edit', '') }}/${member.id}`);
                
                // Show modal
                $('#memberDetailsModal').modal('show');
            })
            .fail(function(error) {
                console.error('Error loading member details:', error);
                toastr.error('Failed to load member details');
            });
    };

    // Delete member
    window.deleteMember = function(memberId) {
        if (confirm('Are you sure you want to delete this member?')) {
            $.ajax({
                url: `{{ route('admin.members.destroy', '') }}/${memberId}`,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .done(function(response) {
                toastr.success('Member deleted successfully');
                loadMembers(currentPage);
            })
            .fail(function(error) {
                console.error('Error deleting member:', error);
                toastr.error('Failed to delete member');
            });
        }
    };

    // Initial load
    loadMembers();
});
</script>
@endpush 