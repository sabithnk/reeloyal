@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Available Tasks</h5>
                </div>
                <div class="card-body">
                    @if($tasks->isEmpty())
                        <p class="text-muted">No tasks available at the moment.</p>
                    @else
                        <div class="list-group">
                            @foreach($tasks as $task)
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-1">{{ $task->name }}</h5>
                                            <p class="mb-1">{{ $task->description }}</p>
                                            <div class="progress mb-2" style="width: 200px;">
                                                @php
                                                    $progress = $task->userProgress ? $task->userProgress->progress : 0;
                                                    $percentage = ($progress / $task->target_value) * 100;
                                                @endphp
                                                <div class="progress-bar" role="progressbar" style="width: {{ $percentage }}%">
                                                    {{ $progress }}/{{ $task->target_value }}
                                                </div>
                                            </div>
                                            <small class="text-muted">
                                                Reward: {{ $task->points }} points
                                                @if($task->end_date)
                                                    | Ends: {{ $task->end_date->diffForHumans() }}
                                                @endif
                                            </small>
                                        </div>
                                        @if(!$task->userProgress || !$task->userProgress->is_completed)
                                            <button class="btn btn-primary update-progress" 
                                                    data-id="{{ $task->id }}"
                                                    data-current="{{ $progress }}"
                                                    data-target="{{ $task->target_value }}">
                                                Update Progress
                                            </button>
                                        @else
                                            <span class="badge bg-success">Completed</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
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
                <h5 class="modal-title">Update Task Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="progressForm">
                    <input type="hidden" id="taskId" name="task_id">
                    <div class="mb-3">
                        <label for="progress" class="form-label">Current Progress</label>
                        <input type="number" class="form-control" id="progress" name="progress" min="0">
                        <small class="text-muted">Target: <span id="targetValue"></span></small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveProgress">Save Progress</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Handle progress update button click
    $('.update-progress').click(function() {
        const taskId = $(this).data('id');
        const currentProgress = $(this).data('current');
        const targetValue = $(this).data('target');
        
        $('#taskId').val(taskId);
        $('#progress').val(currentProgress);
        $('#targetValue').text(targetValue);
        
        const modal = new bootstrap.Modal(document.getElementById('progressModal'));
        modal.show();
    });
    
    // Handle save progress
    $('#saveProgress').click(function() {
        const taskId = $('#taskId').val();
        const progress = $('#progress').val();
        
        $.ajax({
            url: `/gamification/tasks/${taskId}/progress`,
            method: 'POST',
            data: {
                progress: progress
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                toastr.success('Progress updated successfully!');
                location.reload();
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON.message || 'Failed to update progress');
            }
        });
    });
});
</script>
@endpush 