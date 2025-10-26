@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row mb-4">
        <div class="col">
            <h2>Announcement Management</h2>
        </div>
        <div class="col text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#announcementModal">
                <i class="fas fa-plus"></i> Create Announcement
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search announcements...">
                </div>
                <div class="col-md-2">
                    <select id="chapterFilter" class="form-select">
                        <option value="">All Chapters</option>
                        @foreach($chapters as $chapter)
                            <option value="{{ $chapter->id }}">{{ $chapter->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select id="typeFilter" class="form-select">
                        <option value="">All Types</option>
                        <option value="general">General</option>
                        <option value="event">Event</option>
                        <option value="meeting">Meeting</option>
                        <option value="important">Important</option>
                        <option value="update">Update</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select id="priorityFilter" class="form-select">
                        <option value="">All Priorities</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select id="statusFilter" class="form-select">
                        <option value="">Status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select id="visibilityFilter" class="form-select">
                        <option value="">Visibility</option>
                        <option value="1">Public</option>
                        <option value="0">Private</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <div class="d-flex gap-2">
                        <select id="sortBy" class="form-select">
                            <option value="created_at">Date</option>
                            <option value="title">Title</option>
                            <option value="priority">Priority</option>
                        </select>
                        <select id="sortDirection" class="form-select">
                            <option value="desc">↓</option>
                            <option value="asc">↑</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements List -->
    <div id="announcementsContainer">
        <!-- Announcements will be loaded here dynamically -->
    </div>

    <!-- Pagination -->
    <div id="pagination" class="mt-4">
        <!-- Pagination will be loaded here dynamically -->
    </div>
</div>

<!-- Announcement Modal -->
<div class="modal fade" id="announcementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="announcementForm">
                    <input type="hidden" name="announcement_id">
                    
                    <div class="mb-3">
                        <label for="chapter_id" class="form-label">Chapter</label>
                        <select name="chapter_id" id="chapter_id" class="form-select" required>
                            <option value="">Select Chapter</option>
                            @foreach($chapters as $chapter)
                                <option value="{{ $chapter->id }}">{{ $chapter->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea name="content" id="content" class="form-control" rows="5" required></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="type" class="form-label">Type</label>
                            <select name="type" id="type" class="form-select" required>
                                <option value="general">General</option>
                                <option value="event">Event</option>
                                <option value="meeting">Meeting</option>
                                <option value="important">Important</option>
                                <option value="update">Update</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="priority" class="form-label">Priority</label>
                            <select name="priority" id="priority" class="form-select" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="datetime-local" name="start_date" id="start_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="datetime-local" name="end_date" id="end_date" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="is_active" class="form-check-input" checked>
                                <label for="is_active" class="form-check-label">Active</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_public" id="is_public" class="form-check-input" checked>
                                <label for="is_public" class="form-check-label">Public</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="announcementForm" class="btn btn-primary">Save</button>
            </div>
        </div>
    </div>
</div>

<style>
.announcement-card {
    transition: all 0.3s ease;
}

.announcement-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.announcement-card .card-header {
    background-color: #f8f9fa;
}

.announcement-card.high-priority {
    border-left: 4px solid #dc3545;
}

.announcement-card.medium-priority {
    border-left: 4px solid #ffc107;
}

.announcement-card.low-priority {
    border-left: 4px solid #0dcaf0;
}

.announcement-meta {
    margin-top: 1rem;
}

.announcement-meta .badge {
    margin-right: 0.5rem;
}

.announcement-actions {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.announcement-card:hover .announcement-actions {
    opacity: 1;
}

@media (max-width: 768px) {
    .announcement-actions {
        opacity: 1;
    }
}
</style>
@endsection 