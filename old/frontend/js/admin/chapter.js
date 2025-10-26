class ChapterManagement {
    constructor() {
        this.chapters = [];
        this.currentPage = 1;
        this.perPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            business_id: '',
            is_active: ''
        };
        this.sortBy = 'created_at';
        this.sortDirection = 'desc';
        
        this.initializeEventListeners();
        this.loadChapters();
    }

    initializeEventListeners() {
        // Search and filter events
        document.getElementById('chapterSearch').addEventListener('input', debounce(() => {
            this.filters.search = document.getElementById('chapterSearch').value;
            this.currentPage = 1;
            this.loadChapters();
        }, 300));

        document.getElementById('businessFilter').addEventListener('change', () => {
            this.filters.business_id = document.getElementById('businessFilter').value;
            this.currentPage = 1;
            this.loadChapters();
        });

        document.getElementById('statusFilter').addEventListener('change', () => {
            this.filters.is_active = document.getElementById('statusFilter').value;
            this.currentPage = 1;
            this.loadChapters();
        });

        // Sort events
        document.querySelectorAll('.sort-header').forEach(header => {
            header.addEventListener('click', () => {
                const field = header.dataset.field;
                if (this.sortBy === field) {
                    this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortBy = field;
                    this.sortDirection = 'asc';
                }
                this.loadChapters();
            });
        });

        // Pagination events
        document.getElementById('prevPage').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadChapters();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.loadChapters();
            }
        });

        // Form submission
        document.getElementById('chapterForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleFormSubmit();
        });

        // Modal events
        document.getElementById('addChapterBtn').addEventListener('click', () => {
            this.showAddModal();
        });

        // Close modal events
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.hideModals();
            });
        });
    }

    async loadChapters() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.perPage,
                sort_by: this.sortBy,
                sort_direction: this.sortDirection,
                ...this.filters
            });

            const response = await fetch(`/api/chapters?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.chapters = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderChapters();
                this.updatePagination();
            } else {
                showError('Failed to load chapters');
            }
        } catch (error) {
            console.error('Error loading chapters:', error);
            showError('Error loading chapters');
        }
    }

    renderChapters() {
        const tbody = document.getElementById('chaptersTableBody');
        tbody.innerHTML = '';

        this.chapters.forEach(chapter => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${chapter.name}</td>
                <td>${chapter.business?.name || 'N/A'}</td>
                <td>${chapter.leader?.name || 'N/A'}</td>
                <td>${chapter.member_count}</td>
                <td>${chapter.event_count}</td>
                <td>
                    <span class="badge ${chapter.is_active ? 'badge-success' : 'badge-danger'}">
                        ${chapter.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-info" onclick="chapterManagement.showEditModal(${chapter.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-${chapter.is_active ? 'warning' : 'success'}" 
                                onclick="chapterManagement.${chapter.is_active ? 'deactivate' : 'activate'}(${chapter.id})">
                            <i class="fas fa-${chapter.is_active ? 'ban' : 'check'}"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="chapterManagement.delete(${chapter.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updatePagination() {
        document.getElementById('currentPage').textContent = this.currentPage;
        document.getElementById('totalPages').textContent = this.totalPages;
        document.getElementById('prevPage').disabled = this.currentPage === 1;
        document.getElementById('nextPage').disabled = this.currentPage === this.totalPages;
    }

    showAddModal() {
        document.getElementById('chapterForm').reset();
        document.getElementById('chapterModalTitle').textContent = 'Add New Chapter';
        document.getElementById('chapterModal').classList.remove('hidden');
    }

    showEditModal(chapterId) {
        const chapter = this.chapters.find(c => c.id === chapterId);
        if (!chapter) return;

        document.getElementById('chapterModalTitle').textContent = 'Edit Chapter';
        document.getElementById('chapterId').value = chapter.id;
        document.getElementById('chapterName').value = chapter.name;
        document.getElementById('chapterDescription').value = chapter.description || '';
        document.getElementById('businessId').value = chapter.business_id;
        document.getElementById('leaderId').value = chapter.leader_id;
        document.getElementById('meetingLocation').value = chapter.meeting_location || '';
        
        if (chapter.meeting_schedule) {
            document.getElementById('meetingSchedule').value = JSON.stringify(chapter.meeting_schedule);
        }

        document.getElementById('chapterModal').classList.remove('hidden');
    }

    hideModals() {
        document.getElementById('chapterModal').classList.add('hidden');
    }

    async handleFormSubmit() {
        const formData = new FormData(document.getElementById('chapterForm'));
        const chapterId = formData.get('chapter_id');

        try {
            const response = await fetch(`/api/chapters${chapterId ? `/${chapterId}` : ''}`, {
                method: chapterId ? 'PUT' : 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showSuccess(data.message);
                this.hideModals();
                this.loadChapters();
            } else {
                showError(data.message || 'Failed to save chapter');
            }
        } catch (error) {
            console.error('Error saving chapter:', error);
            showError('Error saving chapter');
        }
    }

    async activate(chapterId) {
        try {
            const response = await fetch(`/api/chapters/${chapterId}/activate`, {
                method: 'POST'
            });

            const data = await response.json();

            if (data.success) {
                showSuccess(data.message);
                this.loadChapters();
            } else {
                showError(data.message || 'Failed to activate chapter');
            }
        } catch (error) {
            console.error('Error activating chapter:', error);
            showError('Error activating chapter');
        }
    }

    async deactivate(chapterId) {
        try {
            const response = await fetch(`/api/chapters/${chapterId}/deactivate`, {
                method: 'POST'
            });

            const data = await response.json();

            if (data.success) {
                showSuccess(data.message);
                this.loadChapters();
            } else {
                showError(data.message || 'Failed to deactivate chapter');
            }
        } catch (error) {
            console.error('Error deactivating chapter:', error);
            showError('Error deactivating chapter');
        }
    }

    async delete(chapterId) {
        if (!confirm('Are you sure you want to delete this chapter?')) return;

        try {
            const response = await fetch(`/api/chapters/${chapterId}`, {
                method: 'DELETE'
            });

            const data = await response.json();

            if (data.success) {
                showSuccess(data.message);
                this.loadChapters();
            } else {
                showError(data.message || 'Failed to delete chapter');
            }
        } catch (error) {
            console.error('Error deleting chapter:', error);
            showError('Error deleting chapter');
        }
    }
}

// Initialize chapter management
const chapterManagement = new ChapterManagement(); 