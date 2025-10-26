@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Chapter Events</h1>
        <button id="createEventBtn" class="btn btn-primary">
            <i class="fas fa-plus"></i> Create Event
        </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="eventTypeFilter" class="block text-sm font-medium text-gray-700">Event Type</label>
                <select id="eventTypeFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">All Types</option>
                    <option value="meeting">Meeting</option>
                    <option value="workshop">Workshop</option>
                    <option value="social">Social</option>
                    <option value="conference">Conference</option>
                    <option value="training">Training</option>
                </select>
            </div>
            <div>
                <label for="eventStatusFilter" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="eventStatusFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">All Statuses</option>
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div>
                <label for="eventSearch" class="block text-sm font-medium text-gray-700">Search</label>
                <input type="text" id="eventSearch" 
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                    placeholder="Search events...">
            </div>
        </div>
    </div>

    <!-- Events Grid -->
    <div id="eventsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Events will be dynamically loaded here -->
    </div>

    <!-- Pagination -->
    <div id="pagination" class="mt-6">
        <!-- Pagination will be dynamically loaded here -->
    </div>
</div>

<!-- Create/Edit Event Modal -->
<div id="eventModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Create Event</h2>
            <button class="close-modal">&times;</button>
        </div>
        <form id="eventForm" class="space-y-4">
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
                <input type="text" id="title" name="title" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="3"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700">Type</label>
                    <select id="type" name="type" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="meeting">Meeting</option>
                        <option value="workshop">Workshop</option>
                        <option value="social">Social</option>
                        <option value="conference">Conference</option>
                        <option value="training">Training</option>
                    </select>
                </div>
                <div>
                    <label for="capacity" class="block text-sm font-medium text-gray-700">Capacity</label>
                    <input type="number" id="capacity" name="capacity" required min="0"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                    <input type="datetime-local" id="start_date" name="start_date" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                    <input type="datetime-local" id="end_date" name="end_date" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                </div>
            </div>
            <div>
                <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                <input type="text" id="location" name="location" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label for="registration_deadline" class="block text-sm font-medium text-gray-700">Registration Deadline</label>
                <input type="datetime-local" id="registration_deadline" name="registration_deadline" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="status" name="status" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div class="flex justify-end space-x-4">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Event</button>
            </div>
        </form>
    </div>
</div>

<!-- Event Details Modal -->
<div id="eventDetailsModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="event-title text-xl font-bold"></h2>
            <button class="close-modal">&times;</button>
        </div>
        <div class="space-y-4">
            <div>
                <h3 class="text-lg font-semibold">Description</h3>
                <p class="event-description text-gray-600"></p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h3 class="text-lg font-semibold">Type</h3>
                    <p class="event-type"></p>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">Status</h3>
                    <p class="event-status"></p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h3 class="text-lg font-semibold">Dates</h3>
                    <p class="event-dates"></p>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">Location</h3>
                    <p class="event-location"></p>
                </div>
            </div>
            <div>
                <h3 class="text-lg font-semibold">Capacity</h3>
                <p class="event-capacity"></p>
            </div>
            <div>
                <h3 class="text-lg font-semibold">Attendees</h3>
                <div class="attendees-list space-y-2">
                    <!-- Attendees will be dynamically loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background-color: white;
    padding: 2rem;
    border-radius: 0.5rem;
    width: 100%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.close-modal {
    font-size: 1.5rem;
    cursor: pointer;
    color: #666;
}

.event-card {
    background-color: white;
    border-radius: 0.5rem;
    padding: 1.5rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.event-type {
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    font-weight: 500;
}

.event-type.meeting { background-color: #E3F2FD; color: #1976D2; }
.event-type.workshop { background-color: #E8F5E9; color: #2E7D32; }
.event-type.social { background-color: #FFF3E0; color: #F57C00; }
.event-type.conference { background-color: #F3E5F5; color: #7B1FA2; }
.event-type.training { background-color: #E0F7FA; color: #0097A7; }

.event-status {
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
    font-weight: 500;
    text-transform: capitalize;
}

.event-status.draft { background-color: #ECEFF1; color: #546E7A; }
.event-status.active { background-color: #E8F5E9; color: #2E7D32; }
.event-status.cancelled { background-color: #FFEBEE; color: #C62828; }
.event-status.completed { background-color: #E3F2FD; color: #1976D2; }

.event-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    margin-top: 1rem;
}

.attendee-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem;
    border-radius: 0.25rem;
    background-color: #F5F5F5;
}

.attendee-avatar {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    object-fit: cover;
}

.attendee-info h4 {
    font-weight: 500;
    margin: 0;
}

.attendee-info p {
    font-size: 0.875rem;
    color: #666;
    margin: 0;
}

.toast {
    position: fixed;
    bottom: 1rem;
    right: 1rem;
    padding: 1rem;
    border-radius: 0.25rem;
    color: white;
    z-index: 1000;
}

.toast-success { background-color: #4CAF50; }
.toast-error { background-color: #F44336; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/event-management.js') }}"></script>
@endpush 