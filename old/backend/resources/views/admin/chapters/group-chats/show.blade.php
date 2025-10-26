@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $chat->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.group-chats.edit', [$chapter, $chat]) }}" class="btn btn-sm btn-primary">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        @if(!$chat->is_mandatory)
                        <form action="{{ route('chapters.group-chats.destroy', [$chapter, $chat]) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this group chat?')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <!-- Chat Messages -->
                            <div class="chat-messages" style="height: 500px; overflow-y: auto;">
                                @forelse($chat->messages as $message)
                                <div class="message {{ $message->user_id === auth()->id() ? 'message-right' : 'message-left' }}">
                                    <div class="message-header">
                                        <strong>{{ $message->user->name }}</strong>
                                        <small class="text-muted">{{ $message->created_at->diffForHumans() }}</small>
                                    </div>
                                    <div class="message-body">
                                        {!! $message->content !!}
                                    </div>
                                    @if($message->attachments->isNotEmpty())
                                    <div class="message-attachments">
                                        @foreach($message->attachments as $attachment)
                                        <a href="{{ $attachment->url }}" class="btn btn-sm btn-light" target="_blank">
                                            <i class="fas fa-paperclip"></i> {{ $attachment->filename }}
                                        </a>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                                @empty
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-comments fa-3x mb-3"></i>
                                    <p>No messages yet. Start the conversation!</p>
                                </div>
                                @endforelse
                            </div>

                            <!-- Message Input -->
                            <form action="{{ route('chapters.group-chats.messages.store', [$chapter, $chat]) }}" method="POST" class="mt-3">
                                @csrf
                                <div class="input-group">
                                    <textarea class="form-control" name="content" rows="2" placeholder="Type your message..." required></textarea>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="attachFile">
                                            <i class="fas fa-paperclip"></i>
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i> Send
                                        </button>
                                    </div>
                                </div>
                                <input type="file" name="attachments[]" id="fileInput" multiple style="display: none">
                            </form>
                        </div>

                        <div class="col-md-4">
                            <!-- Chat Info -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Chat Information</h5>
                                </div>
                                <div class="card-body">
                                    <dl class="row mb-0">
                                        <dt class="col-sm-4">Type</dt>
                                        <dd class="col-sm-8">{{ ucfirst($chat->type) }}</dd>

                                        <dt class="col-sm-4">Status</dt>
                                        <dd class="col-sm-8">
                                            <span class="badge badge-{{ $chat->status === 'active' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($chat->status) }}
                                            </span>
                                        </dd>

                                        <dt class="col-sm-4">Created</dt>
                                        <dd class="col-sm-8">{{ $chat->created_at->format('M d, Y H:i') }}</dd>

                                        <dt class="col-sm-4">Last Message</dt>
                                        <dd class="col-sm-8">{{ $chat->last_message_at ? $chat->last_message_at->diffForHumans() : 'No messages' }}</dd>
                                    </dl>
                                </div>
                            </div>

                            <!-- Participants -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Participants ({{ $chat->participants->count() }})</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        @foreach($chat->participants as $participant)
                                        <div class="list-group-item">
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $participant->user->avatar_url }}" class="rounded-circle mr-2" width="32" height="32">
                                                <div>
                                                    <h6 class="mb-0">{{ $participant->user->name }}</h6>
                                                    <small class="text-muted">{{ $participant->role }}</small>
                                                </div>
                                                @if($chat->is_mandatory && $participant->user_id !== auth()->id())
                                                <form action="{{ route('chapters.group-chats.participants.destroy', [$chapter, $chat, $participant]) }}" method="POST" class="ml-auto">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to remove this participant?')">
                                                        <i class="fas fa-user-minus"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @if(!$chat->is_mandatory)
                                <div class="card-footer">
                                    <button type="button" class="btn btn-primary btn-block" data-toggle="modal" data-target="#addParticipantsModal">
                                        <i class="fas fa-user-plus"></i> Add Participants
                                    </button>
                                </div>
                                @endif
                            </div>

                            <!-- Chat Settings -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Chat Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="custom-control custom-switch mb-2">
                                        <input type="checkbox" class="custom-control-input" id="settings[allow_file_sharing]" {{ $chat->settings['allow_file_sharing'] ? 'checked' : '' }} disabled>
                                        <label class="custom-control-label" for="settings[allow_file_sharing]">Allow File Sharing</label>
                                    </div>

                                    <div class="custom-control custom-switch mb-2">
                                        <input type="checkbox" class="custom-control-input" id="settings[allow_mentions]" {{ $chat->settings['allow_mentions'] ? 'checked' : '' }} disabled>
                                        <label class="custom-control-label" for="settings[allow_mentions]">Allow @mentions</label>
                                    </div>

                                    <div class="custom-control custom-switch mb-2">
                                        <input type="checkbox" class="custom-control-input" id="settings[require_approval]" {{ $chat->settings['require_approval'] ? 'checked' : '' }} disabled>
                                        <label class="custom-control-label" for="settings[require_approval]">Require Approval for New Messages</label>
                                    </div>

                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="settings[enable_notifications]" {{ $chat->settings['enable_notifications'] ? 'checked' : '' }} disabled>
                                        <label class="custom-control-label" for="settings[enable_notifications]">Enable Notifications</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Participants Modal -->
<div class="modal fade" id="addParticipantsModal" tabindex="-1" role="dialog" aria-labelledby="addParticipantsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('chapters.group-chats.participants.store', [$chapter, $chat]) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addParticipantsModalLabel">Add Participants</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="members">Select Members</label>
                        <select class="form-control select2" id="members" name="members[]" multiple required>
                            @foreach($chapter->activeMembers as $member)
                                @if(!$chat->participants->contains('user_id', $member->user_id))
                                <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Participants</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.chat-messages {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 0.25rem;
}

.message {
    margin-bottom: 1rem;
    max-width: 80%;
}

.message-left {
    margin-right: auto;
}

.message-right {
    margin-left: auto;
}

.message-header {
    margin-bottom: 0.25rem;
}

.message-body {
    padding: 0.5rem 1rem;
    background: white;
    border-radius: 0.25rem;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.message-right .message-body {
    background: #007bff;
    color: white;
}

.message-attachments {
    margin-top: 0.5rem;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: 'Select members to add',
        allowClear: true
    });

    $('#attachFile').click(function() {
        $('#fileInput').click();
    });

    $('#fileInput').change(function() {
        if (this.files.length > 0) {
            // Handle file attachments
            // You can show a preview or upload immediately
        }
    });

    // Auto-scroll to bottom of chat
    $('.chat-messages').scrollTop($('.chat-messages')[0].scrollHeight);
});
</script>
@endpush 