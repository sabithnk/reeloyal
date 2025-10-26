class ChapterEvents {
    constructor(options) {
        this.chapterId = options.chapterId;
        this.userId = options.userId;
        this.userName = options.userName;
        this.userRole = options.userRole;
        
        this.eventContainer = document.querySelector('.event-container');
        this.attendanceContainer = document.querySelector('.attendance-container');
        this.networkingContainer = document.querySelector('.networking-container');
        
        this.initialize();
    }

    initialize() {
        // Initialize event listeners
        this.initializeEventListeners();
        
        // Initialize real-time updates
        this.initializeRealTimeUpdates();
        
        // Initialize attendance tracking
        this.initializeAttendanceTracking();
        
        // Initialize networking activities
        this.initializeNetworkingActivities();
    }

    initializeEventListeners() {
        // Event form submission
        document.getElementById('eventForm')?.addEventListener('submit', (e) => this.handleEventSubmit(e));
        
        // Attendance form submission
        document.getElementById('attendanceForm')?.addEventListener('submit', (e) => this.handleAttendanceSubmit(e));
        
        // Networking activity form submission
        document.getElementById('networkingForm')?.addEventListener('submit', (e) => this.handleNetworkingSubmit(e));
        
        // Event status changes
        document.querySelectorAll('.event-status-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => this.handleEventStatusChange(e));
        });
    }

    initializeRealTimeUpdates() {
        // Subscribe to chapter events channel
        Echo.private(`chapter.${this.chapterId}`)
            .listen('EventCreated', (e) => {
                this.handleEventCreated(e.event);
            })
            .listen('EventUpdated', (e) => {
                this.handleEventUpdated(e.event);
            })
            .listen('EventCancelled', (e) => {
                this.handleEventCancelled(e.event);
            })
            .listen('AttendanceUpdated', (e) => {
                this.handleAttendanceUpdated(e.attendance);
            })
            .listen('NetworkingActivityCreated', (e) => {
                this.handleNetworkingActivityCreated(e.activity);
            })
            .listen('NetworkingActivityVerified', (e) => {
                this.handleNetworkingActivityVerified(e.activity);
            });
    }

    initializeAttendanceTracking() {
        // Initialize attendance tracking if container exists
        if (this.attendanceContainer) {
            this.loadAttendanceRecords();
        }
    }

    initializeNetworkingActivities() {
        // Initialize networking activities if container exists
        if (this.networkingContainer) {
            this.loadNetworkingActivities();
        }
    }

    async handleEventSubmit(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        
        try {
            const response = await fetch(form.action, {
                method: form.method,
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess('Event saved successfully');
                
                if (form.dataset.redirect) {
                    window.location.href = form.dataset.redirect;
                }
            }
        } catch (error) {
            console.error('Error saving event:', error);
            this.showError('Failed to save event. Please try again.');
        }
    }

    async handleAttendanceSubmit(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        
        try {
            const response = await fetch(form.action, {
                method: form.method,
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess('Attendance updated successfully');
                this.updateAttendanceDisplay(data.attendance);
            }
        } catch (error) {
            console.error('Error updating attendance:', error);
            this.showError('Failed to update attendance. Please try again.');
        }
    }

    async handleNetworkingSubmit(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        
        try {
            const response = await fetch(form.action, {
                method: form.method,
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess('Networking activity recorded successfully');
                this.addNetworkingActivity(data.activity);
            }
        } catch (error) {
            console.error('Error recording networking activity:', error);
            this.showError('Failed to record networking activity. Please try again.');
        }
    }

    async handleEventStatusChange(e) {
        const eventId = e.target.dataset.eventId;
        const newStatus = e.target.value;
        
        try {
            const response = await fetch(`/chapters/${this.chapterId}/events/${eventId}/status`, {
                method: 'PUT',
                body: JSON.stringify({ status: newStatus }),
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.showSuccess('Event status updated successfully');
                this.updateEventStatus(eventId, newStatus);
            }
        } catch (error) {
            console.error('Error updating event status:', error);
            this.showError('Failed to update event status. Please try again.');
        }
    }

    handleEventCreated(event) {
        if (this.eventContainer) {
            this.addEventToList(event);
        }
    }

    handleEventUpdated(event) {
        if (this.eventContainer) {
            this.updateEventInList(event);
        }
    }

    handleEventCancelled(event) {
        if (this.eventContainer) {
            this.updateEventStatus(event.id, 'cancelled');
        }
    }

    handleAttendanceUpdated(attendance) {
        if (this.attendanceContainer) {
            this.updateAttendanceDisplay(attendance);
        }
    }

    handleNetworkingActivityCreated(activity) {
        if (this.networkingContainer) {
            this.addNetworkingActivity(activity);
        }
    }

    handleNetworkingActivityVerified(activity) {
        if (this.networkingContainer) {
            this.updateNetworkingActivityStatus(activity);
        }
    }

    async loadAttendanceRecords() {
        try {
            const response = await fetch(`/chapters/${this.chapterId}/attendance`);
            if (response.ok) {
                const data = await response.json();
                this.renderAttendanceRecords(data.records);
            }
        } catch (error) {
            console.error('Error loading attendance records:', error);
            this.showError('Failed to load attendance records.');
        }
    }

    async loadNetworkingActivities() {
        try {
            const response = await fetch(`/chapters/${this.chapterId}/networking`);
            if (response.ok) {
                const data = await response.json();
                this.renderNetworkingActivities(data.activities);
            }
        } catch (error) {
            console.error('Error loading networking activities:', error);
            this.showError('Failed to load networking activities.');
        }
    }

    addEventToList(event) {
        const eventHtml = this.createEventHtml(event);
        const eventList = this.eventContainer.querySelector('.event-list');
        eventList.insertAdjacentHTML('afterbegin', eventHtml);
    }

    updateEventInList(event) {
        const eventElement = this.eventContainer.querySelector(`[data-event-id="${event.id}"]`);
        if (eventElement) {
            eventElement.outerHTML = this.createEventHtml(event);
        }
    }

    updateEventStatus(eventId, status) {
        const eventElement = this.eventContainer.querySelector(`[data-event-id="${eventId}"]`);
        if (eventElement) {
            const statusBadge = eventElement.querySelector('.event-status');
            statusBadge.className = `event-status badge badge-${this.getStatusBadgeClass(status)}`;
            statusBadge.textContent = status;
        }
    }

    updateAttendanceDisplay(attendance) {
        const attendanceElement = this.attendanceContainer.querySelector(`[data-attendance-id="${attendance.id}"]`);
        if (attendanceElement) {
            attendanceElement.outerHTML = this.createAttendanceHtml(attendance);
        }
    }

    addNetworkingActivity(activity) {
        const activityHtml = this.createNetworkingActivityHtml(activity);
        const activityList = this.networkingContainer.querySelector('.networking-list');
        activityList.insertAdjacentHTML('afterbegin', activityHtml);
    }

    updateNetworkingActivityStatus(activity) {
        const activityElement = this.networkingContainer.querySelector(`[data-activity-id="${activity.id}"]`);
        if (activityElement) {
            const statusBadge = activityElement.querySelector('.activity-status');
            statusBadge.className = `activity-status badge badge-${this.getStatusBadgeClass(activity.status)}`;
            statusBadge.textContent = activity.status;
        }
    }

    createEventHtml(event) {
        return `
            <div class="event-item" data-event-id="${event.id}">
                <div class="event-header">
                    <h5 class="event-title">${event.title}</h5>
                    <span class="event-status badge badge-${this.getStatusBadgeClass(event.status)}">
                        ${event.status}
                    </span>
                </div>
                <div class="event-body">
                    <p class="event-description">${event.description}</p>
                    <div class="event-details">
                        <div class="event-date">
                            <i class="fas fa-calendar"></i> ${this.formatDate(event.start_date)}
                        </div>
                        <div class="event-time">
                            <i class="fas fa-clock"></i> ${this.formatTime(event.start_time)}
                        </div>
                        <div class="event-location">
                            <i class="fas fa-map-marker-alt"></i> ${event.location}
                        </div>
                    </div>
                </div>
                <div class="event-footer">
                    <div class="event-stats">
                        <span class="attendance-count">
                            <i class="fas fa-users"></i> ${event.attendance_count} attendees
                        </span>
                        <span class="networking-count">
                            <i class="fas fa-handshake"></i> ${event.networking_count} activities
                        </span>
                    </div>
                    <div class="event-actions">
                        <a href="/chapters/${this.chapterId}/events/${event.id}" class="btn btn-sm btn-primary">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
        `;
    }

    createAttendanceHtml(attendance) {
        return `
            <div class="attendance-item" data-attendance-id="${attendance.id}">
                <div class="attendance-header">
                    <div class="member-info">
                        <img src="${attendance.member.avatar_url}" class="member-avatar" alt="${attendance.member.name}">
                        <div class="member-details">
                            <h6 class="member-name">${attendance.member.name}</h6>
                            <span class="member-role">${attendance.member.role}</span>
                        </div>
                    </div>
                    <span class="attendance-status badge badge-${this.getStatusBadgeClass(attendance.status)}">
                        ${attendance.status}
                    </span>
                </div>
                <div class="attendance-body">
                    <div class="attendance-time">
                        <i class="fas fa-clock"></i> ${this.formatTime(attendance.check_in_time)}
                    </div>
                    ${attendance.notes ? `
                        <div class="attendance-notes">
                            <i class="fas fa-sticky-note"></i> ${attendance.notes}
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    createNetworkingActivityHtml(activity) {
        return `
            <div class="networking-item" data-activity-id="${activity.id}">
                <div class="networking-header">
                    <div class="member-info">
                        <img src="${activity.member.avatar_url}" class="member-avatar" alt="${activity.member.name}">
                        <div class="member-details">
                            <h6 class="member-name">${activity.member.name}</h6>
                            <span class="member-role">${activity.member.role}</span>
                        </div>
                    </div>
                    <span class="activity-status badge badge-${this.getStatusBadgeClass(activity.status)}">
                        ${activity.status}
                    </span>
                </div>
                <div class="networking-body">
                    <div class="activity-type">
                        <i class="fas fa-tag"></i> ${activity.type}
                    </div>
                    <div class="activity-description">
                        ${activity.description}
                    </div>
                    <div class="activity-time">
                        <i class="fas fa-clock"></i> ${this.formatTime(activity.created_at)}
                    </div>
                </div>
            </div>
        `;
    }

    getStatusBadgeClass(status) {
        const classes = {
            active: 'success',
            completed: 'info',
            cancelled: 'danger',
            pending: 'warning',
            verified: 'success',
            disputed: 'danger'
        };
        
        return classes[status] || 'secondary';
    }

    formatDate(date) {
        return new Date(date).toLocaleDateString();
    }

    formatTime(time) {
        return new Date(time).toLocaleTimeString();
    }

    showSuccess(message) {
        // Implement your preferred notification system
        console.log('Success:', message);
    }

    showError(message) {
        // Implement your preferred notification system
        console.error('Error:', message);
    }
}

// Initialize events when document is ready
document.addEventListener('DOMContentLoaded', () => {
    const eventContainer = document.querySelector('.event-container');
    if (eventContainer) {
        const eventOptions = {
            chapterId: eventContainer.dataset.chapterId,
            userId: eventContainer.dataset.userId,
            userName: eventContainer.dataset.userName,
            userRole: eventContainer.dataset.userRole
        };

        window.chapterEvents = new ChapterEvents(eventOptions);
    }
}); 