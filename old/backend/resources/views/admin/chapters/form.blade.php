@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ isset($chapter) ? 'Edit Chapter' : 'Create Chapter' }}</h3>
                </div>
                <form action="{{ isset($chapter) ? route('chapters.update', $chapter) : route('chapters.store') }}" method="POST">
                    @csrf
                    @if(isset($chapter))
                        @method('PUT')
                    @endif

                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Chapter Name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $chapter->name ?? '') }}" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="type">Chapter Type</label>
                            <select class="form-control @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="">Select Type</option>
                                @foreach($types as $type)
                                    <option value="{{ $type }}" {{ old('type', $chapter->type ?? '') == $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4">{{ old('description', $chapter->description ?? '') }}</textarea>
                            @error('description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        @if(isset($chapter))
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                                <option value="active" {{ old('status', $chapter->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $chapter->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                        @endif

                        <div class="form-group">
                            <label for="settings">Settings</label>
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="allow_member_invites" name="settings[allow_member_invites]" value="1" {{ old('settings.allow_member_invites', $chapter->settings['allow_member_invites'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="allow_member_invites">Allow Member Invites</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="require_approval" name="settings[require_approval]" value="1" {{ old('settings.require_approval', $chapter->settings['require_approval'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="require_approval">Require Approval for New Members</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="allow_public_events" name="settings[allow_public_events]" value="1" {{ old('settings.allow_public_events', $chapter->settings['allow_public_events'] ?? false) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="allow_public_events">Allow Public Events</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="enable_networking" name="settings[enable_networking]" value="1" {{ old('settings.enable_networking', $chapter->settings['enable_networking'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="enable_networking">Enable Networking Features</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            {{ isset($chapter) ? 'Update Chapter' : 'Create Chapter' }}
                        </button>
                        <a href="{{ route('chapters.index') }}" class="btn btn-default">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize any JavaScript components here
    });
</script>
@endpush 