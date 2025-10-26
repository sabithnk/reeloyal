@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Message Management</h5>
                    <div>
                        <span class="badge bg-primary" id="unreadCountBadge" style="display: none;">0</span>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#messageModal">
                            <i class="fas fa-plus"></i> New Message
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <select class="form-select" id="messageTypeFilter">
                                <option value="">All Types</option>
                                <option value="direct">Direct Message</option>
                                <option value="announcement">Announcement</option>
                                <option value="notification">Notification</option>
                                <option value="system">System Message</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="messagePriorityFilter">
                                <option value="">All Priorities</option>
                                <option value="high">High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="messageStatusFilter">
                                <option value="">All Status</option>
                                <option value="draft">Draft</option>
                                <option value="sent">Sent</option>
                                <option value="delivered">Delivered</option>
                                <option value="read">Read</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control" id="messageSearch" placeholder="Search messages...">
                        </div>
                    </div>

                    <!-- View Tabs -->
                    <ul class="nav nav-tabs mb-4">
                        <li class="nav-item">
                            <a class="nav-link active" id="inboxTab" href="#">Inbox</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="sentTab" href="#">Sent</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="draftsTab" href="#">Drafts</a>
                        </li>
                    </ul>

                    <!-- Sort -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <select class="form-select" id="messageSort">
                                <option value="created_at_desc">Newest First</option>
                                <option value="created_at_asc">Oldest First</option>
                                <option value="priority_desc">Priority (High to Low)</option>
                                <option value="priority_asc">Priority (Low to High)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Messages List -->
                    <div id="messagesContainer" class="row"></div>

                    <!-- Pagination -->
                    <div id="paginationContainer" class="row mt-4"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="messageForm">
                    <div class="mb-3">
                        <label class="form-label">Chapter</label>
                        <select class="form-select" name="chapter_id" required>
                            <option value="">Select Chapter</option>
                            @foreach($chapters as $chapter)
                                <option value="{{ $chapter->id }}">{{ $chapter->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Recipient</label>
                        <select class="form-select" name="recipient_id">
                            <option value="">Select Recipient</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" name="subject" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message Type</label>
                        <select class="form-select" name="type" required>
                            <option value="direct">Direct Message</option>
                            <option value="announcement">Announcement</option>
                            <option value="notification">Notification</option>
                            <option value="system">System Message</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-select" name="priority" required>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea class="form-control" name="content" rows="5" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="draft">Save as Draft</option>
                            <option value="sent">Send Now</option>
                        </select>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Message View Modal -->
<div class="modal fade" id="messageViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">View Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="messageViewContent"></div>
            </div>
        </div>
    </div>
</div>

<style>
.message-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}

.message-card:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.message-card.unread {
    border-left: 4px solid #007bff;
    background: #f8f9fa;
}

.message-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.message-type {
    display: flex;
    align-items: center;
    gap: 10px;
}

.message-body {
    margin-bottom: 15px;
}

.message-subject {
    margin-bottom: 5px;
    font-weight: 600;
}

.message-preview {
    color: #666;
    margin-bottom: 0;
}

.message-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 10px;
    border-top: 1px solid #eee;
}

.message-sender {
    color: #666;
    font-size: 0.9em;
}

.message-actions {
    display: flex;
    gap: 10px;
}

.message-view {
    padding: 20px;
}

.message-view-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.message-meta {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 10px;
}

.message-view-body {
    margin-bottom: 20px;
}

.message-sender {
    color: #666;
    margin-bottom: 15px;
}

.message-content {
    white-space: pre-wrap;
}

.message-thread {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.thread-message {
    padding: 15px;
    margin-bottom: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.thread-message.active {
    background: #e9ecef;
}

.thread-message-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 0.9em;
}

.thread-sender {
    font-weight: 600;
}

.thread-date {
    color: #666;
}

.thread-content {
    white-space: pre-wrap;
}

.message-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #eee;
}
</style>

@push('scripts')
<script src="{{ asset('js/message-management.js') }}"></script>
@endpush
@endsection 