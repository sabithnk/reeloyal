@extends('admin.layouts.app')

@section('title', 'Section Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Section Management</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" onclick="sectionManagement.showAddModal()">
                            <i class="fas fa-plus"></i> Add New Section
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <input type="text" id="sectionSearch" class="form-control" placeholder="Search sections...">
                        </div>
                        <div class="col-md-2">
                            <select id="serviceTypeFilter" class="form-control">
                                <option value="">All Service Types</option>
                                <option value="delivery">Delivery</option>
                                <option value="pickup">Pickup</option>
                                <option value="dine_in">Dine In</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="serviceTypeFlagFilter" class="form-control">
                                <option value="">All Flags</option>
                                <option value="food">Food</option>
                                <option value="grocery">Grocery</option>
                                <option value="pharmacy">Pharmacy</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="isActiveFilter" class="form-control">
                                <option value="">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="dineInActiveFilter" class="form-control">
                                <option value="">All Dine-in</option>
                                <option value="1">Enabled</option>
                                <option value="0">Disabled</option>
                            </select>
                        </div>
                    </div>

                    <!-- Section Table -->
                    <div class="table-responsive">
                        <table id="sectionTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Service Type</th>
                                    <th>Service Type Flag</th>
                                    <th>Status</th>
                                    <th>Dine-in</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Sections will be loaded here -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-3">
                        <nav>
                            <ul class="pagination">
                                <!-- Pagination will be loaded here -->
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Section Modal -->
<div class="modal fade" id="sectionModal" tabindex="-1" role="dialog" aria-labelledby="sectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sectionModalLabel">Add New Section</h5>
                <button type="button" class="close close-modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="sectionForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="name">Section Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="service_type">Service Type</label>
                                <select class="form-control" id="service_type" name="service_type" required>
                                    <option value="delivery">Delivery</option>
                                    <option value="pickup">Pickup</option>
                                    <option value="dine_in">Dine In</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="service_type_flag">Service Type Flag</label>
                                <select class="form-control" id="service_type_flag" name="service_type_flag" required>
                                    <option value="food">Food</option>
                                    <option value="grocery">Grocery</option>
                                    <option value="pharmacy">Pharmacy</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="color">Color</label>
                                <input type="color" class="form-control" id="color" name="color">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="referral_amount">Referral Amount</label>
                                <input type="number" class="form-control" id="referral_amount" name="referral_amount" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="delivery_charge">Delivery Charge</label>
                                <input type="number" class="form-control" id="delivery_charge" name="delivery_charge" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="near_by_radius">Near By Radius (meters)</label>
                                <input type="number" class="form-control" id="near_by_radius" name="near_by_radius" min="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="section_image">Section Image</label>
                                <input type="file" class="form-control" id="section_image" name="section_image" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Section</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin/sections.js') }}"></script>
@endpush 