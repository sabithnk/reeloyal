class EventManagement {
    constructor() {
        this.events = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            type: '',
            status: '',
            search: ''
        };
        this.sortBy = 'start_date';
        this.sortOrder = 'desc';
        
        this.initializeEventListeners();
        this.loadEvents();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('eventTypeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadEvents();
        });

        document.getElementById('eventStatusFilter')?.addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadEvents();
        });

        document.getElementById('eventSearch')?.addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadEvents();
        }, 300));

        // Sort listeners
        document.querySelectorAll('.sort-header').forEach(header => {
            header.addEventListener('click', () => {
                const field = header.dataset.sort;
                if (this.sortBy === field) {
                    this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortBy = field;
                    this.sortOrder = 'desc';
                }
                this.loadEvents();
            });
        });

        // Form submission listeners
        document.getElementById('eventForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleEventSubmit();
        });

        // Modal listeners
        document.getElementById('createEventBtn')?.addEventListener('click', () => {
            this.showCreateModal();
        });

        // Close modal listeners
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.hideModals();
            });
        });
    }

    async loadEvents() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                type: this.filters.type,
                status: this.filters.status,
                search: this.filters.search,
                sort_by: this.sortBy,
                sort_order: this.sortOrder
            });

            const response = await fetch(`/api/events?${queryParams}`);
            const data = await response.json();

            if (data.status === 'success') {
                this.events = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderEvents();
                this.renderPagination();
            }
        } catch (error) {
            console.error('Error loading events:', error);
            showToast('Error loading events', 'error');
        }
    }

    renderEvents() {
        const container = document.getElementById('eventsContainer');
        if (!container) return;

        container.innerHTML = this.events.map(event => `
            <div class="event-card" data-event-id="${event.id}">
                <div class="event-header">
                    <h3>${event.title}</h3>
                    <span class="event-type ${event.type}">${event.type}</span>
                </div>
                <div class="event-details">
                    <p><i class="fas fa-calendar"></i> ${formatDate(event.start_date)} - ${formatDate(event.end_date)}</p>
                    <p><i class="fas fa-map-marker-alt"></i> ${event.location}</p>
                    <p><i class="fas fa-users"></i> ${event.attendees_count}/${event.capacity} attendees</p>
                </div>
                <div class="event-status ${event.status}">
                    ${event.status}
                </div>
                <div class="event-actions">
                    <button class="btn btn-primary" onclick="eventManagement.viewEvent(${event.id})">
                        View Details
                    </button>
                    ${event.can_register ? `
                        <button class="btn btn-success" onclick="eventManagement.registerForEvent(${event.id})">
                            Register
                        </button>
                    ` : ''}
                    ${event.can_cancel ? `
                        <button class="btn btn-danger" onclick="eventManagement.cancelEvent(${event.id})">
                            Cancel
                        </button>
                    ` : ''}
                </div>
            </div>
        `).join('');
    }

    renderPagination() {
        const container = document.getElementById('pagination');
        if (!container) return;

        let html = '<div class="pagination">';
        
        // Previous button
        html += `
            <button class="btn btn-sm" 
                ${this.currentPage === 1 ? 'disabled' : ''}
                onclick="eventManagement.changePage(${this.currentPage - 1})">
                Previous
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            html += `
                <button class="btn btn-sm ${i === this.currentPage ? 'active' : ''}"
                    onclick="eventManagement.changePage(${i})">
                    ${i}
                </button>
            `;
        }

        // Next button
        html += `
            <button class="btn btn-sm"
                ${this.currentPage === this.totalPages ? 'disabled' : ''}
                onclick="eventManagement.changePage(${this.currentPage + 1})">
                Next
            </button>
        `;

        html += '</div>';
        container.innerHTML = html;
    }

    async handleEventSubmit() {
        const form = document.getElementById('eventForm');
        const formData = new FormData(form);
        const eventId = formData.get('event_id');

        try {
            const response = await fetch(`/api/events${eventId ? `/${eventId}` : ''}`, {
                method: eventId ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.hideModals();
                this.loadEvents();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting event:', error);
            showToast('Error submitting event', 'error');
        }
    }

    async viewEvent(eventId) {
        try {
            const response = await fetch(`/api/events/${eventId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const event = data.data;
                this.showEventDetails(event);
            }
        } catch (error) {
            console.error('Error loading event details:', error);
            showToast('Error loading event details', 'error');
        }
    }

    async registerForEvent(eventId) {
        try {
            const response = await fetch(`/api/events/${eventId}/register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    member_id: currentUser.id
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadEvents();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error registering for event:', error);
            showToast('Error registering for event', 'error');
        }
    }

    async cancelEvent(eventId) {
        if (!confirm('Are you sure you want to cancel this event?')) return;

        try {
            const response = await fetch(`/api/events/${eventId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadEvents();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error cancelling event:', error);
            showToast('Error cancelling event', 'error');
        }
    }

    showCreateModal() {
        const modal = document.getElementById('eventModal');
        if (!modal) return;

        document.getElementById('eventForm').reset();
        document.getElementById('eventForm').removeAttribute('data-event-id');
        document.querySelector('#eventModal .modal-title').textContent = 'Create Event';
        modal.classList.remove('hidden');
    }

    showEditModal(event) {
        const modal = document.getElementById('eventModal');
        if (!modal) return;

        const form = document.getElementById('eventForm');
        form.setAttribute('data-event-id', event.id);
        
        // Populate form fields
        Object.keys(event).forEach(key => {
            const input = form.elements[key];
            if (input) {
                input.value = event[key];
            }
        });

        document.querySelector('#eventModal .modal-title').textContent = 'Edit Event';
        modal.classList.remove('hidden');
    }

    showEventDetails(event) {
        const modal = document.getElementById('eventDetailsModal');
        if (!modal) return;

        modal.querySelector('.event-title').textContent = event.title;
        modal.querySelector('.event-description').textContent = event.description;
        modal.querySelector('.event-type').textContent = event.type;
        modal.querySelector('.event-dates').textContent = 
            `${formatDate(event.start_date)} - ${formatDate(event.end_date)}`;
        modal.querySelector('.event-location').textContent = event.location;
        modal.querySelector('.event-capacity').textContent = 
            `${event.attendees_count}/${event.capacity} attendees`;
        modal.querySelector('.event-status').textContent = event.status;

        // Render attendees list
        const attendeesList = modal.querySelector('.attendees-list');
        attendeesList.innerHTML = event.attendees.map(attendee => `
            <div class="attendee-item">
                <img src="${attendee.avatar || '/images/default-avatar.png'}" 
                    alt="${attendee.name}" class="attendee-avatar">
                <div class="attendee-info">
                    <h4>${attendee.name}</h4>
                    <p>${attendee.status}</p>
                </div>
            </div>
        `).join('');

        modal.classList.remove('hidden');
    }

    hideModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.add('hidden');
        });
    }

    changePage(page) {
        this.currentPage = page;
        this.loadEvents();
    }
}

// Helper functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Initialize event management
const eventManagement = new EventManagement(); 