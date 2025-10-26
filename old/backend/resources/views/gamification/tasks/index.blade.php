@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Available Tasks</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @forelse($tasks as $task)
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">{{ $task->name }}</h5>
                                        <p class="card-text">{{ $task->description }}</p>
                                        
                                        <div class="mb-3">
                                            <h6>Progress</h6>
                                            <div class="progress">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: {{ $task->progress }}%"
                                                     aria-valuenow="{{ $task->progress }}" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                    {{ $task->progress }}%
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge bg-primary me-2">
                                                    {{ $task->points }} Points
                                                </span>
                                                <span class="badge bg-info">
                                                    {{ $task->type }}
                                                </span>
                                            </div>
                                            <small class="text-muted">
                                                Ends {{ $task->end_date->diffForHumans() }}
                                            </small>
                                        </div>

                                        @if($task->type === 'manual')
                                            <div class="mt-3">
                                                <button type="button" 
                                                        class="btn btn-primary btn-sm"
                                                        onclick="updateProgress({{ $task->id }})">
                                                    Update Progress
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">No tasks available at the moment.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Progress Update Modal -->
<div class="modal fade" id="progressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="progressForm">
                    <input type="hidden" id="taskId" name="task_id">
                    <div class="mb-3">
                        <label for="progress" class="form-label">Progress (%)</label>
                        <input type="range" class="form-range" id="progress" name="progress" 
                               min="0" max="100" step="1">
                        <div class="text-center mt-2">
                            <span id="progressValue">0</span>%
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitProgress()">Update</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function updateProgress(taskId) {
    document.getElementById('taskId').value = taskId;
    document.getElementById('progress').value = 0;
    document.getElementById('progressValue').textContent = '0';
    new bootstrap.Modal(document.getElementById('progressModal')).show();
}

document.getElementById('progress').addEventListener('input', function() {
    document.getElementById('progressValue').textContent = this.value;
});

function submitProgress() {
    const taskId = document.getElementById('taskId').value;
    const progress = document.getElementById('progress').value;

    fetch(`/gamification/tasks/${taskId}/progress`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ progress })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed to update progress');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating progress');
    });
}
</script>
@endpush 