@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Chapter Reports</h5>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reportModal">
                            <i class="fas fa-plus"></i> Create Report
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <select id="reportTypeFilter" class="form-select">
                                <option value="">All Types</option>
                                <option value="member_stats">Member Statistics</option>
                                <option value="event_stats">Event Statistics</option>
                                <option value="financial_stats">Financial Statistics</option>
                                <option value="attendance_stats">Attendance Statistics</option>
                                <option value="custom">Custom Report</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" id="reportSearch" class="form-control" placeholder="Search reports...">
                        </div>
                        <div class="col-md-3">
                            <select id="reportSort" class="form-select">
                                <option value="created_at_desc">Newest First</option>
                                <option value="created_at_asc">Oldest First</option>
                                <option value="title_asc">Title (A-Z)</option>
                                <option value="title_desc">Title (Z-A)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Reports Grid -->
                    <div id="reportsContainer" class="row">
                        <!-- Reports will be dynamically inserted here -->
                    </div>

                    <!-- Pagination -->
                    <div id="paginationContainer" class="mt-4">
                        <!-- Pagination will be dynamically inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit Report Modal -->
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="reportForm">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Report Type</label>
                        <select name="type" class="form-select" required>
                            <option value="member_stats">Member Statistics</option>
                            <option value="event_stats">Event Statistics</option>
                            <option value="financial_stats">Financial Statistics</option>
                            <option value="attendance_stats">Attendance Statistics</option>
                            <option value="custom">Custom Report</option>
                        </select>
                    </div>
                    <div id="customReportOptions" class="mb-3" style="display: none;">
                        <label class="form-label">Metrics</label>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="total_members" class="form-check-input">
                                    <label class="form-check-label">Total Members</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="active_members" class="form-check-input">
                                    <label class="form-check-label">Active Members</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="new_members" class="form-check-input">
                                    <label class="form-check-label">New Members</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="total_events" class="form-check-input">
                                    <label class="form-check-label">Total Events</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="total_revenue" class="form-check-input">
                                    <label class="form-check-label">Total Revenue</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" name="metrics[]" value="total_expenses" class="form-check-input">
                                    <label class="form-check-label">Total Expenses</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="date_range_start" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" name="date_range_end" class="form-control">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="reportForm" class="btn btn-primary">Create Report</button>
            </div>
        </div>
    </div>
</div>

<!-- View Report Modal -->
<div class="modal fade" id="reportViewModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Report Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reportViewContent">
                    <!-- Report content will be dynamically inserted here -->
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.report-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.report-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.report-header {
    padding: 1rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.report-type {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.report-body {
    padding: 1rem;
}

.report-title {
    margin: 0;
    font-weight: 600;
}

.report-description {
    color: #666;
    margin: 0.5rem 0 0;
    font-size: 0.9rem;
}

.report-footer {
    padding: 1rem;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.report-meta {
    color: #666;
    font-size: 0.9rem;
}

.report-meta span {
    margin-right: 1rem;
}

.stat-item {
    text-align: center;
}

.stat-label {
    display: block;
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.stat-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 600;
    color: #333;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="{{ asset('js/report-management.js') }}"></script>
@endpush 