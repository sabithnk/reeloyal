@extends('layouts.admin')

@section('title', 'Businesses')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Businesses</h1>
        <a href="{{ route('admin.businesses.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Business
        </a>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form id="filterForm" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="Name, email, phone...">
                </div>
                <div class="col-md-2">
                    <label for="business_type" class="form-label">Business Type</label>
                    <select class="form-select" id="business_type" name="business_type">
                        <option value="">All Types</option>
                        @foreach($businessTypes as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="business_category" class="form-label">Category</label>
                    <select class="form-select" id="business_category" name="business_category">
                        <option value="">All Categories</option>
                        @foreach($businessCategories as $category)
                            <option value="{{ $category }}">{{ ucfirst($category) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_verified" class="form-label">Verification</label>
                    <select class="form-select" id="is_verified" name="is_verified">
                        <option value="">All</option>
                        <option value="1">Verified</option>
                        <option value="0">Unverified</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_active" class="form-label">Status</label>
                    <select class="form-select" id="is_active" name="is_active">
                        <option value="">All</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Businesses Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="businessesTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Logo</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($businesses as $business)
                            <tr>
                                <td>
                                    @if($business->logo)
                                        <img src="{{ asset('storage/' . $business->logo) }}" alt="{{ $business->name }}" class="img-thumbnail" style="max-width: 50px;">
                                    @else
                                        <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                            <i class="fas fa-building"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $business->name }}</div>
                                    <small class="text-muted">{{ $business->email }}</small>
                                </td>
                                <td>{{ ucfirst($business->business_type) }}</td>
                                <td>{{ ucfirst($business->business_category) }}</td>
                                <td>
                                    <div>{{ $business->phone }}</div>
                                    <small class="text-muted">{{ $business->website }}</small>
                                </td>
                                <td>
                                    <div>{{ $business->city }}, {{ $business->state }}</div>
                                    <small class="text-muted">{{ $business->country }}</small>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        @if($business->is_verified)
                                            <span class="badge bg-success">Verified</span>
                                        @else
                                            <span class="badge bg-warning">Unverified</span>
                                        @endif
                                        @if($business->is_active)
                                            <span class="badge bg-primary">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('admin.businesses.show', $business->id) }}" class="btn btn-sm btn-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.businesses.edit', $business->id) }}" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteBusiness({{ $business->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-end mt-4">
                {{ $businesses->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this business? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#businessesTable').DataTable({
            pageLength: 25,
            order: [[1, 'asc']],
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    });

    // Handle filter form submission
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        const params = new URLSearchParams(new FormData(this));
        window.location.href = `${window.location.pathname}?${params.toString()}`;
    });

    // Handle business deletion
    let businessToDelete = null;
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

    function deleteBusiness(id) {
        businessToDelete = id;
        deleteModal.show();
    }

    $('#confirmDelete').on('click', function() {
        if (businessToDelete) {
            axios.delete(`/api/businesses/${businessToDelete}`)
                .then(response => {
                    toastr.success('Business deleted successfully');
                    window.location.reload();
                })
                .catch(error => {
                    toastr.error(error.response?.data?.message || 'Failed to delete business');
                })
                .finally(() => {
                    deleteModal.hide();
                });
        }
    });
</script>
@endpush 