@extends('layouts.admin')

@section('title', 'Chapter Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Management</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" id="addChapterBtn">
                            <i class="fas fa-plus"></i> Add New Chapter
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="form-group">
                                <input type="text" class="form-control" id="chapterSearch" placeholder="Search chapters...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <select class="form-control" id="businessFilter">
                                    <option value="">All Businesses</option>
                                    <!-- Business options will be populated dynamically -->
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <select class="form-control" id="statusFilter">
                                    <option value="">All Status</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Chapters Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th class="sort-header" data-field="name">Name</th>
                                    <th class="sort-header" data-field="business_id">Business</th>
                                    <th class="sort-header" data-field="leader_id">Leader</th>
                                    <th class="sort-header" data-field="member_count">Members</th>
                                    <th class="sort-header" data-field="event_count">Events</th>
                                    <th class="sort-header" data-field="is_active">Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="chaptersTableBody">
                                <!-- Chapters will be populated dynamically -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            Showing page <span id="currentPage">1</span> of <span id="totalPages">1</span>
                        </div>
                        <div>
                            <button class="btn btn-sm btn-secondary" id="prevPage" disabled>Previous</button>
                            <button class="btn btn-sm btn-secondary" id="nextPage" disabled>Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chapter Modal -->
<div class="modal fade" id="chapterModal" tabindex="-1" role="dialog" aria-labelledby="chapterModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="chapterModalTitle">Add New Chapter</h5>
                <button type="button" class="close close-modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="chapterForm">
                <div class="modal-body">
                    <input type="hidden" id="chapterId" name="chapter_id">
                    
                    <div class="form-group">
                        <label for="chapterName">Name</label>
                        <input type="text" class="form-control" id="chapterName" name="name" required>
                    </div>

                    <div class="form-group">
                        <label for="chapterDescription">Description</label>
                        <textarea class="form-control" id="chapterDescription" name="description" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="businessId">Business</label>
                        <select class="form-control" id="businessId" name="business_id" required>
                            <option value="">Select Business</option>
                            <!-- Business options will be populated dynamically -->
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="leaderId">Leader</label>
                        <select class="form-control" id="leaderId" name="leader_id" required>
                            <option value="">Select Leader</option>
                            <!-- Leader options will be populated dynamically -->
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="meetingLocation">Meeting Location</label>
                        <input type="text" class="form-control" id="meetingLocation" name="meeting_location">
                    </div>

                    <div class="form-group">
                        <label for="meetingSchedule">Meeting Schedule</label>
                        <textarea class="form-control" id="meetingSchedule" name="meeting_schedule" rows="3"></textarea>
                        <small class="form-text text-muted">Enter schedule in JSON format</small>
                    </div>

                    <div class="form-group">
                        <label for="logo">Logo</label>
                        <input type="file" class="form-control-file" id="logo" name="logo" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label for="coverImage">Cover Image</label>
                        <input type="file" class="form-control-file" id="coverImage" name="cover_image" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Chapter</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin/chapter.js') }}"></script>
@endpush 