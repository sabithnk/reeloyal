@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Chapter Group Chats</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.group-chats.create', $chapter) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Group Chat
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $stats['total_chats'] }}</h3>
                                    <p>Total Chats</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $stats['mandatory_chats'] }}</h3>
                                    <p>Mandatory Chats</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-user-check"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $stats['topic_chats'] }}</h3>
                                    <p>Topic Chats</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-hashtag"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3>{{ $stats['total_participants'] }}</h3>
                                    <p>Total Participants</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Participants</th>
                                    <th>Last Message</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($chats as $chat)
                                <tr>
                                    <td>
                                        <a href="{{ route('chapters.group-chats.show', [$chapter, $chat]) }}">
                                            {{ $chat->name }}
                                            @if($chat->isMandatory())
                                                <i class="fas fa-lock text-warning"></i>
                                            @endif
                                        </a>
                                    </td>
                                    <td>{{ $chat->type }}</td>
                                    <td>{{ $chat->participants_count }}</td>
                                    <td>
                                        @if($chat->last_message)
                                            <small>{{ Str::limit($chat->last_message->content, 50) }}</small>
                                            <br>
                                            <small class="text-muted">{{ $chat->last_message->created_at->diffForHumans() }}</small>
                                        @else
                                            <span class="text-muted">No messages yet</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $chat->isMandatory() ? 'warning' : 'success' }}">
                                            {{ $chat->isMandatory() ? 'Mandatory' : 'Optional' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('chapters.group-chats.show', [$chapter, $chat]) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if(!$chat->isMandatory())
                                            <a href="{{ route('chapters.group-chats.edit', [$chapter, $chat]) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('chapters.group-chats.destroy', [$chapter, $chat]) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this group chat?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">No group chats found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $chats->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 