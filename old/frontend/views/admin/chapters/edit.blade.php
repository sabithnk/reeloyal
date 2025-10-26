@extends('layouts.admin')

@section('title', 'Edit Chapter')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Chapter</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.chapters.show', $chapter->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Chapter
                        </a>
                    </div>
                </div>
                <form id="editChapterForm" enctype="multipart/form-data">
                    <div class="card-body">
                        <input type="hidden" name="chapter_id" value="{{ $chapter->id }}">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name">Chapter Name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="{{ $chapter->name }}" required>
                                </div>

                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3">{{ $chapter->description }}</textarea>
                                </div>

                                <div class="form-group">
                                    <label for="business_id">Business</label>
                                    <select class="form-control" id="business_id" name="business_id" required>
                                        <option value="">Select Business</option>
                                        @foreach($businesses as $business)
                                            <option value="{{ $business->id }}" {{ $chapter->business_id == $business->id ? 'selected' : '' }}>
                                                {{ $business->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="leader_id">Leader</label>
                                    <select class="form-control" id="leader_id" name="leader_id" required>
                                        <option value="">Select Leader</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" {{ $chapter->leader_id == $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="meeting_location">Meeting Location</label>
                                    <input type="text" class="form-control" id="meeting_location" name="meeting_location" value="{{ $chapter->meeting_location }}">
                                </div>

                                <div class="form-group">
                                    <label for="meeting_schedule">Meeting Schedule</label>
                                    <textarea class="form-control" id="meeting_schedule" name="meeting_schedule" rows="3">{{ $chapter->meeting_schedule }}</textarea>
                                    <small class="form-text text-muted">Enter schedule in JSON format</small>
                                </div>

                                <div class="form-group">
                                    <label for="logo">Logo</label>
                                    @if($chapter->logo)
                                        <div class="mb-2">
                                            <img src="{{ asset('storage/' . $chapter->logo) }}" alt="Current Logo" class="img-thumbnail" style="max-height: 100px;">
                                        </div>
                                    @endif
                                    <input type="file" class="form-control-file" id="logo" name="logo" accept="image/*">
                                </div>

                                <div class="form-group">
                                    <label for="cover_image">Cover Image</label>
                                    @if($chapter->cover_image)
                                        <div class="mb-2">
                                            <img src="{{ asset('storage/' . $chapter->cover_image) }}" alt="Current Cover" class="img-thumbnail" style="max-height: 100px;">
                                        </div>
                                    @endif
                                    <input type="file" class="form-control-file" id="cover_image" name="cover_image" accept="image/*">
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" {{ $chapter->is_active ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('admin.chapters.show', $chapter->id) }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editChapterForm');
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        try {
            const formData = new FormData(form);
            const response = await fetch(`/api/chapters/${formData.get('chapter_id')}`, {
                method: 'PUT',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showSuccess(data.message);
                window.location.href = "{{ route('admin.chapters.show', $chapter->id) }}";
            } else {
                showError(data.message || 'Failed to update chapter');
            }
        } catch (error) {
            console.error('Error updating chapter:', error);
            showError('Error updating chapter');
        }
    });
});
</script>
@endpush 