@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Lucky Draw</h1>
        <a href="{{ route('admin.gamification.lucky-draws.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Lucky Draws
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Lucky Draw Details</h6>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.gamification.lucky-draws.update', $luckyDraw) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Lucky Draw Name</label>
                            <input type="text" 
                                   class="form-control @error('name') is-invalid @enderror" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $luckyDraw->name) }}" 
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="prize" class="form-label">Prize</label>
                            <input type="text" 
                                   class="form-control @error('prize') is-invalid @enderror" 
                                   id="prize" 
                                   name="prize" 
                                   value="{{ old('prize', $luckyDraw->prize) }}" 
                                   required>
                            @error('prize')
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
                              required>{{ old('description', $luckyDraw->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="ticket_price" class="form-label">Ticket Price (Points)</label>
                            <input type="number" 
                                   class="form-control @error('ticket_price') is-invalid @enderror" 
                                   id="ticket_price" 
                                   name="ticket_price" 
                                   value="{{ old('ticket_price', $luckyDraw->ticket_price) }}" 
                                   min="1" 
                                   required>
                            @error('ticket_price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="max_tickets_per_user" class="form-label">Max Tickets Per User</label>
                            <input type="number" 
                                   class="form-control @error('max_tickets_per_user') is-invalid @enderror" 
                                   id="max_tickets_per_user" 
                                   name="max_tickets_per_user" 
                                   value="{{ old('max_tickets_per_user', $luckyDraw->max_tickets_per_user) }}" 
                                   min="1" 
                                   required>
                            @error('max_tickets_per_user')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="datetime-local" 
                                   class="form-control @error('start_date') is-invalid @enderror" 
                                   id="start_date" 
                                   name="start_date" 
                                   value="{{ old('start_date', $luckyDraw->start_date->format('Y-m-d\TH:i')) }}" 
                                   required>
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="datetime-local" 
                                   class="form-control @error('end_date') is-invalid @enderror" 
                                   id="end_date" 
                                   name="end_date" 
                                   value="{{ old('end_date', $luckyDraw->end_date->format('Y-m-d\TH:i')) }}" 
                                   required>
                            @error('end_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="number_of_winners" class="form-label">Number of Winners</label>
                            <input type="number" 
                                   class="form-control @error('number_of_winners') is-invalid @enderror" 
                                   id="number_of_winners" 
                                   name="number_of_winners" 
                                   value="{{ old('number_of_winners', $luckyDraw->number_of_winners) }}" 
                                   min="1" 
                                   required>
                            @error('number_of_winners')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="max_tickets" class="form-label">Maximum Tickets</label>
                            <input type="number" 
                                   class="form-control @error('max_tickets') is-invalid @enderror" 
                                   id="max_tickets" 
                                   name="max_tickets" 
                                   value="{{ old('max_tickets', $luckyDraw->max_tickets) }}">
                            <small class="text-muted">Leave empty for unlimited tickets</small>
                            @error('max_tickets')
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
                               {{ old('is_active', $luckyDraw->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Active</label>
                        @error('is_active')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @if($luckyDraw->winners_drawn)
                    <div class="alert alert-info">
                        <h5>Winners</h5>
                        <ul class="list-unstyled">
                            @foreach($luckyDraw->winners as $winner)
                                <li>
                                    {{ $winner->user->name }} ({{ $winner->user->email }})
                                    <small class="text-muted">- Won on {{ $winner->created_at->format('M d, Y H:i') }}</small>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Lucky Draw
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Set minimum end date to start date
    $('#start_date').change(function() {
        $('#end_date').attr('min', $(this).val());
    });

    // Validate end date is after start date
    $('#end_date').change(function() {
        const startDate = new Date($('#start_date').val());
        const endDate = new Date($(this).val());
        
        if (endDate <= startDate) {
            alert('End date must be after start date');
            $(this).val('');
        }
    });

    // Validate max tickets per user is not greater than max tickets
    $('#max_tickets_per_user, #max_tickets').change(function() {
        const maxTickets = $('#max_tickets').val();
        const maxTicketsPerUser = $('#max_tickets_per_user').val();
        
        if (maxTickets && maxTicketsPerUser > maxTickets) {
            alert('Max tickets per user cannot be greater than maximum tickets');
            $('#max_tickets_per_user').val(maxTickets);
        }
    });
});
</script>
@endpush
@endsection 