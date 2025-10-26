@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Badge</h1>
        <a href="{{ route('admin.gamification.badges.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Badges
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Badge Details</h6>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.gamification.badges.update', $badge) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Badge Name</label>
                            <input type="text" 
                                   class="form-control @error('name') is-invalid @enderror" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $badge->name) }}" 
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="image" class="form-label">Badge Image</label>
                            <input type="file" 
                                   class="form-control @error('image') is-invalid @enderror" 
                                   id="image" 
                                   name="image" 
                                   accept="image/*">
                            <small class="text-muted">Recommended size: 128x128 pixels</small>
                            @if($badge->image_path)
                                <div class="mt-2">
                                    <img src="{{ asset($badge->image_path) }}" 
                                         alt="{{ $badge->name }}" 
                                         class="img-thumbnail"
                                         style="max-width: 64px;">
                                </div>
                            @endif
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" 
                              id="description" 
                              name="description" 
                              rows="3" 
                              required>{{ old('description', $badge->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="criteria_type" class="form-label">Criteria Type</label>
                            <select class="form-select @error('criteria_type') is-invalid @enderror" 
                                    id="criteria_type" 
                                    name="criteria_type" 
                                    required>
                                <option value="">Select Type</option>
                                <option value="tasks" {{ old('criteria_type', $badge->criteria_type) == 'tasks' ? 'selected' : '' }}>Task Completions</option>
                                <option value="points" {{ old('criteria_type', $badge->criteria_type) == 'points' ? 'selected' : '' }}>Points Earned</option>
                                <option value="referrals" {{ old('criteria_type', $badge->criteria_type) == 'referrals' ? 'selected' : '' }}>Referrals</option>
                                <option value="lucky_draws" {{ old('criteria_type', $badge->criteria_type) == 'lucky_draws' ? 'selected' : '' }}>Lucky Draw Wins</option>
                            </select>
                            @error('criteria_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="threshold" class="form-label">Threshold</label>
                            <input type="number" 
                                   class="form-control @error('threshold') is-invalid @enderror" 
                                   id="threshold" 
                                   name="threshold" 
                                   value="{{ old('threshold', $badge->threshold) }}" 
                                   min="1" 
                                   required>
                            <small class="text-muted">Number of times the criteria must be met</small>
                            @error('threshold')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="form-check">
                        <input type="checkbox" 
                               class="form-check-input @error('is_active') is-invalid @enderror" 
                               id="is_active" 
                               name="is_active" 
                               value="1" 
                               {{ old('is_active', $badge->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Active</label>
                        @error('is_active')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Badge
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Preview image before upload
    $('#image').change(function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    if (this.width !== 128 || this.height !== 128) {
                        alert('Image should be 128x128 pixels for best results');
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
});
</script>
@endpush
@endsection 