@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Document Management</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#documentModal">
                            <i class="fas fa-plus"></i> Upload Document
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <input type="text" id="documentSearch" class="form-control" placeholder="Search documents...">
                        </div>
                        <div class="col-md-3">
                            <select id="documentChapterFilter" class="form-control">
                                <option value="">All Chapters</option>
                                @foreach($chapters as $chapter)
                                    <option value="{{ $chapter->id }}">{{ $chapter->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="documentTypeFilter" class="form-control">
                                <option value="">All Types</option>
                                <option value="pdf">PDF</option>
                                <option value="doc">Word</option>
                                <option value="xls">Excel</option>
                                <option value="ppt">PowerPoint</option>
                                <option value="txt">Text</option>
                                <option value="zip">Archive</option>
                                <option value="jpg">Image</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="documentPublicFilter" class="form-control">
                                <option value="">All Visibility</option>
                                <option value="1">Public</option>
                                <option value="0">Private</option>
                            </select>
                        </div>
                    </div>

                    <!-- Documents List -->
                    <div id="documentsList" class="row">
                        <!-- Documents will be dynamically loaded here -->
                    </div>

                    <!-- Pagination -->
                    <div id="documentsPagination" class="d-flex justify-content-center mt-3">
                        <!-- Pagination will be dynamically loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Document Modal -->
<div class="modal fade" id="documentModal" tabindex="-1" aria-labelledby="documentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="documentModalLabel">Document Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="documentForm">
                    <input type="hidden" name="document_id">
                    
                    <div class="mb-3">
                        <label for="chapter_id" class="form-label">Chapter</label>
                        <select name="chapter_id" id="chapter_id" class="form-control" required>
                            <option value="">Select Chapter</option>
                            @foreach($chapters as $chapter)
                                <option value="{{ $chapter->id }}">{{ $chapter->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">Document Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="file" class="form-label">File</label>
                        <input type="file" class="form-control" id="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.jpg,.jpeg,.png,.gif" required>
                        <small class="text-muted">Maximum file size: 10MB</small>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="is_public" name="is_public" value="1">
                            <label class="form-check-label" for="is_public">Public Document</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" form="documentForm" class="btn btn-primary">Save Document</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.document-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    background: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.document-header {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.document-icon {
    font-size: 2rem;
    margin-right: 15px;
    color: #007bff;
}

.document-info {
    flex-grow: 1;
}

.document-info h3 {
    margin: 0;
    font-size: 1.2rem;
}

.document-info p {
    margin: 5px 0 0;
    color: #666;
}

.document-meta {
    margin-left: 15px;
}

.document-body {
    margin-bottom: 15px;
}

.document-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
}

.document-details p {
    margin: 0;
    color: #666;
}

.document-details i {
    margin-right: 5px;
    color: #007bff;
}

.document-footer {
    display: flex;
    gap: 10px;
}

.badge {
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 0.8rem;
}

.badge.bg-success {
    background-color: #28a745;
    color: white;
}

.badge.bg-warning {
    background-color: #ffc107;
    color: #000;
}
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/document-management.js') }}"></script>
@endpush 