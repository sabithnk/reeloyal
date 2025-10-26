@extends('layouts.app')

@section('title', 'Lucky Draws')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Active Lucky Draws</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @forelse($luckyDraws as $luckyDraw)
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">{{ $luckyDraw->name }}</h5>
                                        <p class="card-text">{{ $luckyDraw->description }}</p>
                                        
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-primary">
                                                    {{ $luckyDraw->tickets_count }} Tickets
                                                </span>
                                                <span class="badge bg-info">
                                                    {{ $luckyDraw->points_required }} Points
                                                </span>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <div class="progress">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: {{ ($luckyDraw->tickets_count / $luckyDraw->max_tickets) * 100 }}%"
                                                     aria-valuenow="{{ $luckyDraw->tickets_count }}" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="{{ $luckyDraw->max_tickets }}">
                                                    {{ $luckyDraw->tickets_count }}/{{ $luckyDraw->max_tickets }} Tickets
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                Ends {{ $luckyDraw->end_date->diffForHumans() }}
                                            </small>
                                            <button type="button" 
                                                    class="btn btn-primary btn-sm"
                                                    onclick="purchaseTicket({{ $luckyDraw->id }})"
                                                    {{ $luckyDraw->tickets_count >= $luckyDraw->max_tickets ? 'disabled' : '' }}>
                                                Purchase Ticket
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">No active lucky draws available.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Purchase Ticket Modal -->
<div class="modal fade" id="purchaseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Purchase Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to purchase a ticket for this lucky draw?</p>
                <p class="text-muted mb-0">This will cost you <span id="pointsRequired">0</span> points.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="confirmPurchase()">Purchase</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let currentLuckyDrawId = null;

function purchaseTicket(luckyDrawId) {
    currentLuckyDrawId = luckyDrawId;
    new bootstrap.Modal(document.getElementById('purchaseModal')).show();
}

function confirmPurchase() {
    if (!currentLuckyDrawId) return;

    fetch(`/gamification/lucky-draws/${currentLuckyDrawId}/tickets`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed to purchase ticket');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while purchasing the ticket');
    });
}
</script>
@endpush 