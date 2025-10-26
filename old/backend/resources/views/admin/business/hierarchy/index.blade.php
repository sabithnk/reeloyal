@extends('admin.layouts.app')

@section('title', 'Business Hierarchy Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Business Hierarchy Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createHierarchyModal">
            <i class="fas fa-plus"></i> New Relationship
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Relationships</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-sitemap fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active Relationships</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['active'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Approval</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Suspended</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['suspended'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-ban fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Relationship Type Distribution Chart -->
    <div class="row mb-4">
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Relationship Type Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4">
                        <canvas id="relationshipTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        @foreach($hierarchies->take(5) as $hierarchy)
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">{{ $hierarchy->parent->name }} → {{ $hierarchy->child->name }}</h6>
                                <small>{{ $hierarchy->created_at->diffForHumans() }}</small>
                            </div>
                            <p class="mb-1">{{ ucfirst($hierarchy->relationship_type) }}</p>
                            <small class="text-muted">Status: {{ ucfirst($hierarchy->status) }}</small>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Relationships Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Relationships</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="hierarchiesTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Parent Business</th>
                            <th>Child Business</th>
                            <th>Relationship Type</th>
                            <th>Status</th>
                            <th>Approved By</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($hierarchies as $hierarchy)
                        <tr>
                            <td>{{ $hierarchy->parent->name }}</td>
                            <td>{{ $hierarchy->child->name }}</td>
                            <td>{{ ucfirst($hierarchy->relationship_type) }}</td>
                            <td>
                                <span class="badge bg-{{ $hierarchy->status === 'approved' ? 'success' : ($hierarchy->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($hierarchy->status) }}
                                </span>
                            </td>
                            <td>{{ $hierarchy->approver ? $hierarchy->approver->name : '-' }}</td>
                            <td>{{ $hierarchy->created_at->format('M d, Y') }}</td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewHierarchyModal{{ $hierarchy->id }}">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editHierarchyModal{{ $hierarchy->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteHierarchyModal{{ $hierarchy->id }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $hierarchies->links() }}
        </div>
    </div>
</div>

<!-- Create Relationship Modal -->
<div class="modal fade" id="createHierarchyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.business.hierarchy.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create New Relationship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="parent_id" class="form-label">Parent Business</label>
                        <select class="form-select" id="parent_id" name="parent_id" required>
                            <option value="">Select Parent Business</option>
                            @foreach($businesses as $business)
                            <option value="{{ $business->id }}">{{ $business->name }} ({{ ucfirst($business->type) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="child_id" class="form-label">Child Business</label>
                        <select class="form-select" id="child_id" name="child_id" required>
                            <option value="">Select Child Business</option>
                            @foreach($businesses as $business)
                            <option value="{{ $business->id }}">{{ $business->name }} ({{ ucfirst($business->type) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="relationship_type" class="form-label">Relationship Type</label>
                        <select class="form-select" id="relationship_type" name="relationship_type" required>
                            <option value="">Select Relationship Type</option>
                            @foreach($relationshipTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Data Sharing Rules</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="inventory">
                            <label class="form-check-label">Inventory</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="pricing">
                            <label class="form-check-label">Pricing</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="orders">
                            <label class="form-check-label">Orders</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="analytics">
                            <label class="form-check-label">Analytics</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Relationship</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View/Edit/Delete Modals -->
@foreach($hierarchies as $hierarchy)
<!-- View Modal -->
<div class="modal fade" id="viewHierarchyModal{{ $hierarchy->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">View Relationship</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <dl class="row">
                    <dt class="col-sm-4">Parent Business</dt>
                    <dd class="col-sm-8">{{ $hierarchy->parent->name }}</dd>

                    <dt class="col-sm-4">Child Business</dt>
                    <dd class="col-sm-8">{{ $hierarchy->child->name }}</dd>

                    <dt class="col-sm-4">Relationship Type</dt>
                    <dd class="col-sm-8">{{ ucfirst($hierarchy->relationship_type) }}</dd>

                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge bg-{{ $hierarchy->status === 'approved' ? 'success' : ($hierarchy->status === 'pending' ? 'warning' : 'danger') }}">
                            {{ ucfirst($hierarchy->status) }}
                        </span>
                    </dd>

                    <dt class="col-sm-4">Approved By</dt>
                    <dd class="col-sm-8">{{ $hierarchy->approver ? $hierarchy->approver->name : '-' }}</dd>

                    <dt class="col-sm-4">Approved At</dt>
                    <dd class="col-sm-8">{{ $hierarchy->approved_at ? $hierarchy->approved_at->format('M d, Y H:i') : '-' }}</dd>

                    <dt class="col-sm-4">Data Sharing Rules</dt>
                    <dd class="col-sm-8">
                        @if($hierarchy->data_sharing_rules)
                            @foreach($hierarchy->data_sharing_rules as $rule)
                                <span class="badge bg-info">{{ ucfirst($rule) }}</span>
                            @endforeach
                        @else
                            -
                        @endif
                    </dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editHierarchyModal{{ $hierarchy->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.business.hierarchy.update', $hierarchy) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Relationship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="pending" {{ $hierarchy->status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ $hierarchy->status === 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ $hierarchy->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                            <option value="suspended" {{ $hierarchy->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Data Sharing Rules</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="inventory" {{ in_array('inventory', $hierarchy->data_sharing_rules ?? []) ? 'checked' : '' }}>
                            <label class="form-check-label">Inventory</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="pricing" {{ in_array('pricing', $hierarchy->data_sharing_rules ?? []) ? 'checked' : '' }}>
                            <label class="form-check-label">Pricing</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="orders" {{ in_array('orders', $hierarchy->data_sharing_rules ?? []) ? 'checked' : '' }}>
                            <label class="form-check-label">Orders</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="data_sharing_rules[]" value="analytics" {{ in_array('analytics', $hierarchy->data_sharing_rules ?? []) ? 'checked' : '' }}>
                            <label class="form-check-label">Analytics</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Relationship</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteHierarchyModal{{ $hierarchy->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.business.hierarchy.destroy', $hierarchy) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title">Delete Relationship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this relationship?</p>
                    <dl class="row">
                        <dt class="col-sm-4">Parent Business</dt>
                        <dd class="col-sm-8">{{ $hierarchy->parent->name }}</dd>

                        <dt class="col-sm-4">Child Business</dt>
                        <dd class="col-sm-8">{{ $hierarchy->child->name }}</dd>

                        <dt class="col-sm-4">Relationship Type</dt>
                        <dd class="col-sm-8">{{ ucfirst($hierarchy->relationship_type) }}</dd>
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Relationship</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#hierarchiesTable').DataTable({
        order: [[5, 'desc']],
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search relationships..."
        }
    });

    // Initialize Relationship Type Chart
    const ctx = document.getElementById('relationshipTypeChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($typeDistribution->pluck('relationship_type')) !!},
            datasets: [{
                data: {!! json_encode($typeDistribution->pluck('count')) !!},
                backgroundColor: [
                    '#4e73df',
                    '#1cc88a',
                    '#36b9cc',
                    '#f6c23e',
                    '#e74a3b'
                ]
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Dynamic form validation
    const parentSelect = document.getElementById('parent_id');
    const childSelect = document.getElementById('child_id');
    const relationshipSelect = document.getElementById('relationship_type');

    function validateRelationship() {
        const parentId = parentSelect.value;
        const childId = childSelect.value;
        const relationshipType = relationshipSelect.value;

        if (!parentId || !childId || !relationshipType) {
            return;
        }

        // Disable submit button if same business is selected
        if (parentId === childId) {
            alert('Parent and Child businesses cannot be the same.');
            childSelect.value = '';
            return;
        }

        // Validate business types based on relationship type
        const parentType = parentSelect.options[parentSelect.selectedIndex].text.match(/\((.*?)\)/)[1];
        const childType = childSelect.options[childSelect.selectedIndex].text.match(/\((.*?)\)/)[1];

        let isValid = true;
        let errorMessage = '';

        switch (relationshipType) {
            case 'brand_distributor':
                if (parentType !== 'brand' || childType !== 'distributor') {
                    isValid = false;
                    errorMessage = 'Brand-Distributor relationship requires a brand as parent and distributor as child.';
                }
                break;
            case 'brand_retailer':
                if (parentType !== 'brand' || childType !== 'retailer') {
                    isValid = false;
                    errorMessage = 'Brand-Retailer relationship requires a brand as parent and retailer as child.';
                }
                break;
            case 'distributor_retailer':
                if (parentType !== 'distributor' || childType !== 'retailer') {
                    isValid = false;
                    errorMessage = 'Distributor-Retailer relationship requires a distributor as parent and retailer as child.';
                }
                break;
        }

        if (!isValid) {
            alert(errorMessage);
            relationshipSelect.value = '';
        }
    }

    parentSelect.addEventListener('change', validateRelationship);
    childSelect.addEventListener('change', validateRelationship);
    relationshipSelect.addEventListener('change', validateRelationship);
});
</script>
@endpush 