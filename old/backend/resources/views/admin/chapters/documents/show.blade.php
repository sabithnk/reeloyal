@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $document->title }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('chapters.documents.edit', [$chapter, $document]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit Document
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="mb-4">
                                        <span class="badge badge-info mr-2">{{ $document->type }}</span>
                                        @if($document->isPrivate())
                                            <span class="badge badge-warning">
                                                <i class="fas fa-lock"></i> Private
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mb-4">
                                        <h5>File Information</h5>
                                        <table class="table table-bordered">
                                            <tr>
                                                <th style="width: 200px;">File Type</th>
                                                <td>
                                                    <i class="fas {{ $document->getFileIcon() }}"></i>
                                                    {{ $document->file_type }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>File Size</th>
                                                <td>{{ $document->getHumanReadableSize() }}</td>
                                            </tr>
                                            <tr>
                                                <th>Uploaded By</th>
                                                <td>{{ $document->user->name }}</td>
                                            </tr>
                                            <tr>
                                                <th>Uploaded At</th>
                                                <td>{{ $document->created_at->format('M d, Y H:i') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Last Updated</th>
                                                <td>{{ $document->updated_at->format('M d, Y H:i') }}</td>
                                            </tr>
                                        </table>
                                    </div>

                                    @if($document->type === 'minutes' || $document->type === 'agenda')
                                    <div class="mb-4">
                                        <h5>Preview</h5>
                                        <div class="document-preview">
                                            @if(in_array($document->file_type, ['application/pdf']))
                                                <iframe src="{{ route('chapters.documents.download', [$chapter, $document]) }}" width="100%" height="500px"></iframe>
                                            @else
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle"></i> Preview not available for this file type.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Quick Actions</h4>
                                </div>
                                <div class="card-body">
                                    <div class="list-group">
                                        <a href="{{ route('chapters.documents.download', [$chapter, $document]) }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-download"></i> Download Document
                                        </a>

                                        @if($document->isPrivate())
                                        <form action="{{ route('chapters.documents.make-public', [$chapter, $document]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-unlock"></i> Make Public
                                            </button>
                                        </form>
                                        @else
                                        <form action="{{ route('chapters.documents.make-private', [$chapter, $document]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="list-group-item list-group-item-action">
                                                <i class="fas fa-lock"></i> Make Private
                                            </button>
                                        </form>
                                        @endif

                                        <form action="{{ route('chapters.documents.destroy', [$chapter, $document]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="list-group-item list-group-item-action text-danger" onclick="return confirm('Are you sure you want to delete this document?')">
                                                <i class="fas fa-trash"></i> Delete Document
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header">
                                    <h4 class="card-title">Audit Log</h4>
                                </div>
                                <div class="card-body">
                                    <div class="timeline">
                                        @forelse($auditLogs as $log)
                                        <div class="time-label">
                                            <span class="bg-info">{{ $log->created_at->format('M d') }}</span>
                                        </div>
                                        <div>
                                            <i class="fas fa-{{ $log->action_icon }} bg-{{ $log->action_color }}"></i>
                                            <div class="timeline-item">
                                                <span class="time">
                                                    <i class="fas fa-clock"></i> {{ $log->created_at->format('H:i') }}
                                                </span>
                                                <h3 class="timeline-header">{{ $log->action }}</h3>
                                                <div class="timeline-body">
                                                    {{ $log->description }}
                                                </div>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="text-center py-3">
                                            <p class="text-muted">No audit logs found</p>
                                        </div>
                                        @endforelse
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
@endsection

@push('styles')
<style>
    .document-preview {
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        padding: 1rem;
        background-color: #f8f9fa;
    }
</style>
@endpush 