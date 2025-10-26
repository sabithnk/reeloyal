class AnnouncementManagement {
    constructor() {
        this.announcements = [];
        this.currentPage = 1;
        this.perPage = 10;
        this.filters = {
            search: '',
            chapter_id: '',
            type: '',
            priority: '',
            is_active: '',
            is_public: ''
        };
        this.sortBy = 'created_at';
        this.sortDirection = 'desc';
        this.initializeEventListeners();
    }

    initializeEventListeners() {
        // Filter event listeners
        document.getElementById('searchInput')?.addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        document.getElementById('chapterFilter')?.addEventListener('change', (e) => {
            this.filters.chapter_id = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        document.getElementById('typeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        document.getElementById('priorityFilter')?.addEventListener('change', (e) => {
            this.filters.priority = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        document.getElementById('statusFilter')?.addEventListener('change', (e) => {
            this.filters.is_active = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        document.getElementById('visibilityFilter')?.addEventListener('change', (e) => {
            this.filters.is_public = e.target.value;
            this.currentPage = 1;
            this.loadAnnouncements();
        });

        // Sort event listeners
        document.getElementById('sortBy')?.addEventListener('change', (e) => {
            this.sortBy = e.target.value;
            this.loadAnnouncements();
        });

        document.getElementById('sortDirection')?.addEventListener('change', (e) => {
            this.sortDirection = e.target.value;
            this.loadAnnouncements();
        });

        // Form submission
        document.getElementById('announcementForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleAnnouncementSubmit();
        });

        // Modal event listeners
        document.getElementById('announcementModal')?.addEventListener('hidden.bs.modal', () => {
            this.resetAnnouncementForm();
        });

        // Load initial data
        this.loadAnnouncements();
    }

    async loadAnnouncements() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.perPage,
                sort_by: this.sortBy,
                sort_direction: this.sortDirection,
                ...this.filters
            });

            const response = await fetch(`/api/announcements?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.announcements = data.data.data;
                this.renderAnnouncements();
                this.renderPagination(data.data);
            } else {
                console.error('Failed to load announcements:', data.message);
            }
        } catch (error) {
            console.error('Error loading announcements:', error);
        }
    }

    renderAnnouncements() {
        const container = document.getElementById('announcementsContainer');
        if (!container) return;

        container.innerHTML = this.announcements.map(announcement => `
            <div class="card mb-3 announcement-card ${announcement.priority}-priority">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="${this.getTypeIcon(announcement.type)} me-2"></i>
                        ${announcement.title}
                    </h5>
                    <div class="announcement-actions">
                        <button class="btn btn-sm btn-outline-primary me-2" onclick="announcementManagement.viewAnnouncement(${announcement.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary me-2" onclick="announcementManagement.editAnnouncement(${announcement.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="announcementManagement.deleteAnnouncement(${announcement.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <p class="card-text">${announcement.content}</p>
                    <div class="announcement-meta">
                        <span class="badge bg-${this.getPriorityClass(announcement.priority)}">${announcement.priority}</span>
                        <span class="badge bg-${announcement.is_active ? 'success' : 'danger'}">${announcement.is_active ? 'Active' : 'Inactive'}</span>
                        <span class="badge bg-${announcement.is_public ? 'info' : 'secondary'}">${announcement.is_public ? 'Public' : 'Private'}</span>
                    </div>
                </div>
                <div class="card-footer text-muted">
                    <small>
                        Chapter: ${announcement.chapter?.name || 'N/A'} |
                        Created by: ${announcement.creator?.name || 'N/A'} |
                        Created: ${new Date(announcement.created_at).toLocaleString()}
                    </small>
                </div>
            </div>
        `).join('');
    }

    renderPagination(data) {
        const pagination = document.getElementById('pagination');
        if (!pagination) return;

        const totalPages = data.last_page;
        let paginationHtml = '<ul class="pagination justify-content-center">';

        // Previous button
        paginationHtml += `
            <li class="page-item ${this.currentPage === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="event.preventDefault(); announcementManagement.changePage(${this.currentPage - 1})">Previous</a>
            </li>
        `;

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            paginationHtml += `
                <li class="page-item ${this.currentPage === i ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="event.preventDefault(); announcementManagement.changePage(${i})">${i}</a>
                </li>
            `;
        }

        // Next button
        paginationHtml += `
            <li class="page-item ${this.currentPage === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="event.preventDefault(); announcementManagement.changePage(${this.currentPage + 1})">Next</a>
            </li>
        `;

        paginationHtml += '</ul>';
        pagination.innerHTML = paginationHtml;
    }

    async handleAnnouncementSubmit() {
        const form = document.getElementById('announcementForm');
        const formData = new FormData(form);
        const announcementId = formData.get('announcement_id');

        try {
            const response = await fetch(`/api/announcements${announcementId ? `/${announcementId}` : ''}`, {
                method: announcementId ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            const data = await response.json();

            if (data.success) {
                this.resetAnnouncementForm();
                this.loadAnnouncements();
                bootstrap.Modal.getInstance(document.getElementById('announcementModal')).hide();
            } else {
                console.error('Failed to save announcement:', data.message);
            }
        } catch (error) {
            console.error('Error saving announcement:', error);
        }
    }

    async viewAnnouncement(id) {
        try {
            const response = await fetch(`/api/announcements/${id}`);
            const data = await response.json();

            if (data.success) {
                const announcement = data.data;
                // Implement view logic (e.g., show in modal)
            } else {
                console.error('Failed to load announcement:', data.message);
            }
        } catch (error) {
            console.error('Error loading announcement:', error);
        }
    }

    async editAnnouncement(id) {
        try {
            const response = await fetch(`/api/announcements/${id}`);
            const data = await response.json();

            if (data.success) {
                this.populateAnnouncementForm(data.data);
                const modal = new bootstrap.Modal(document.getElementById('announcementModal'));
                modal.show();
            } else {
                console.error('Failed to load announcement:', data.message);
            }
        } catch (error) {
            console.error('Error loading announcement:', error);
        }
    }

    async deleteAnnouncement(id) {
        if (!confirm('Are you sure you want to delete this announcement?')) return;

        try {
            const response = await fetch(`/api/announcements/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.success) {
                this.loadAnnouncements();
            } else {
                console.error('Failed to delete announcement:', data.message);
            }
        } catch (error) {
            console.error('Error deleting announcement:', error);
        }
    }

    async toggleAnnouncementStatus(id, activate) {
        try {
            const response = await fetch(`/api/announcements/${id}/${activate ? 'activate' : 'deactivate'}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.success) {
                this.loadAnnouncements();
            } else {
                console.error('Failed to update announcement status:', data.message);
            }
        } catch (error) {
            console.error('Error updating announcement status:', error);
        }
    }

    populateAnnouncementForm(announcement) {
        const form = document.getElementById('announcementForm');
        form.querySelector('[name="announcement_id"]').value = announcement.id;
        form.querySelector('[name="chapter_id"]').value = announcement.chapter_id;
        form.querySelector('[name="title"]').value = announcement.title;
        form.querySelector('[name="content"]').value = announcement.content;
        form.querySelector('[name="type"]').value = announcement.type;
        form.querySelector('[name="priority"]').value = announcement.priority;
        form.querySelector('[name="start_date"]').value = announcement.start_date;
        form.querySelector('[name="end_date"]').value = announcement.end_date;
        form.querySelector('[name="is_active"]').checked = announcement.is_active;
        form.querySelector('[name="is_public"]').checked = announcement.is_public;
    }

    resetAnnouncementForm() {
        const form = document.getElementById('announcementForm');
        form.reset();
        form.querySelector('[name="announcement_id"]').value = '';
    }

    changePage(page) {
        this.currentPage = page;
        this.loadAnnouncements();
    }

    getTypeIcon(type) {
        const icons = {
            general: 'fas fa-bullhorn',
            event: 'fas fa-calendar',
            meeting: 'fas fa-users',
            important: 'fas fa-exclamation-circle',
            update: 'fas fa-sync'
        };
        return icons[type] || 'fas fa-bullhorn';
    }

    getPriorityClass(priority) {
        const classes = {
            high: 'danger',
            medium: 'warning',
            low: 'info'
        };
        return classes[priority] || 'secondary';
    }
}

// Initialize the announcement management system
const announcementManagement = new AnnouncementManagement(); 