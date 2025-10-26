@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ isset($chat) ? 'Edit Group Chat' : 'Create Group Chat' }}</h3>
                </div>
                <form action="{{ isset($chat) ? route('chapters.group-chats.update', [$chapter, $chat]) : route('chapters.group-chats.store', $chapter) }}" method="POST">
                    @csrf
                    @if(isset($chat))
                        @method('PUT')
                    @endif

                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Chat Name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $chat->name ?? '') }}" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="type">Chat Type</label>
                            <select class="form-control @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="">Select Type</option>
                                @foreach($types as $type)
                                    <option value="{{ $type }}" {{ old('type', $chat->type ?? '') == $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        @if(!isset($chat))
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="is_mandatory" name="is_mandatory" value="1" {{ old('is_mandatory', false) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_mandatory">Make this chat mandatory for all members</label>
                            </div>
                            <small class="form-text text-muted">Mandatory chats cannot be deleted and all active members will be automatically added.</small>
                        </div>
                        @endif

                        <div class="form-group">
                            <label>Chat Settings</label>
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="settings[allow_file_sharing]" name="settings[allow_file_sharing]" value="1" {{ old('settings.allow_file_sharing', $chat->settings['allow_file_sharing'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="settings[allow_file_sharing]">Allow File Sharing</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="settings[allow_mentions]" name="settings[allow_mentions]" value="1" {{ old('settings.allow_mentions', $chat->settings['allow_mentions'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="settings[allow_mentions]">Allow @mentions</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="settings[require_approval]" name="settings[require_approval]" value="1" {{ old('settings.require_approval', $chat->settings['require_approval'] ?? false) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="settings[require_approval]">Require Approval for New Messages</label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="settings[enable_notifications]" name="settings[enable_notifications]" value="1" {{ old('settings.enable_notifications', $chat->settings['enable_notifications'] ?? true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="settings[enable_notifications]">Enable Notifications</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            {{ isset($chat) ? 'Update Group Chat' : 'Create Group Chat' }}
                        </button>
                        <a href="{{ route('chapters.group-chats.index', $chapter) }}" class="btn btn-default">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection 