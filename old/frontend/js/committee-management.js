class CommitteeManagement {
    constructor() {
        this.committees = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            status: '',
            type: '',
            search: ''
        };
        this.sortBy = 'created_at';
        this.sortOrder = 'desc';
        
        this.initializeEventListeners();
        this.loadCommittees();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('committeeStatusFilter')?.addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadCommittees();
        });

        document.getElementById('committeeTypeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadCommittees();
        });

        document.getElementById('committeeSearch')?.addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadCommittees();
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
                this.loadCommittees();
            });
        });

        // Form submission listeners
        document.getElementById('committeeForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleCommitteeSubmit();
        });

        // Modal listeners
        document.getElementById('createCommitteeBtn')?.addEventListener('click', () => {
            this.showCreateModal();
        });

        // Close modal listeners
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.hideModals();
            });
        });
    }

    async loadCommittees() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                status: this.filters.status,
                type: this.filters.type,
                search: this.filters.search,
                sort_by: this.sortBy,
                sort_order: this.sortOrder
            });

            const response = await fetch(`/api/committees?${queryParams}`);
            const data = await response.json();

            if (data.status === 'success') {
                this.committees = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderCommittees();
                this.renderPagination();
            }
        } catch (error) {
            console.error('Error loading committees:', error);
            showToast('Error loading committees', 'error');
        }
    }

    renderCommittees() {
        const container = document.getElementById('committeesContainer');
        if (!container) return;

        container.innerHTML = this.committees.map(committee => `
            <div class="committee-card" data-committee-id="${committee.id}">
                <div class="committee-header">
                    <div class="committee-info">
                        <h3>${committee.name}</h3>
                        <p class="committee-type">${committee.type_label}</p>
                    </div>
                    <span class="status-badge ${committee.status}">${committee.status_label}</span>
                </div>
                <div class="committee-details">
                    <p>${committee.description || 'No description available'}</p>
                    <div class="committee-meta">
                        <p><i class="fas fa-calendar"></i> Start: ${formatDate(committee.start_date)}</p>
                        ${committee.end_date ? `
                            <p><i class="fas fa-calendar-times"></i> End: ${formatDate(committee.end_date)}</p>
                        ` : ''}
                        <p><i class="fas fa-users"></i> Members: ${committee.member_count}</p>
                    </div>
                </div>
                <div class="committee-actions">
                    <button class="btn btn-primary" onclick="committeeManagement.viewCommittee(${committee.id})">
                        View Details
                    </button>
                    <button class="btn btn-secondary" onclick="committeeManagement.editCommittee(${committee.id})">
                        Edit
                    </button>
                    ${committee.is_active ? `
                        <button class="btn btn-danger" onclick="committeeManagement.deactivateCommittee(${committee.id})">
                            Deactivate
                        </button>
                    ` : `
                        <button class="btn btn-success" onclick="committeeManagement.activateCommittee(${committee.id})">
                            Activate
                        </button>
                    `}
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
                onclick="committeeManagement.changePage(${this.currentPage - 1})">
                Previous
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            html += `
                <button class="btn btn-sm ${i === this.currentPage ? 'active' : ''}"
                    onclick="committeeManagement.changePage(${i})">
                    ${i}
                </button>
            `;
        }

        // Next button
        html += `
            <button class="btn btn-sm"
                ${this.currentPage === this.totalPages ? 'disabled' : ''}
                onclick="committeeManagement.changePage(${this.currentPage + 1})">
                Next
            </button>
        `;

        html += '</div>';
        container.innerHTML = html;
    }

    async handleCommitteeSubmit() {
        const form = document.getElementById('committeeForm');
        const formData = new FormData(form);
        const committeeId = formData.get('committee_id');

        try {
            const response = await fetch(`/api/committees${committeeId ? `/${committeeId}` : ''}`, {
                method: committeeId ? 'PUT' : 'POST',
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
                this.loadCommittees();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting committee:', error);
            showToast('Error submitting committee', 'error');
        }
    }

    async viewCommittee(committeeId) {
        try {
            const response = await fetch(`/api/committees/${committeeId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const committee = data.data;
                this.showCommitteeDetails(committee);
            }
        } catch (error) {
            console.error('Error loading committee details:', error);
            showToast('Error loading committee details', 'error');
        }
    }

    async editCommittee(committeeId) {
        try {
            const response = await fetch(`/api/committees/${committeeId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const committee = data.data;
                this.showEditModal(committee);
            }
        } catch (error) {
            console.error('Error loading committee details:', error);
            showToast('Error loading committee details', 'error');
        }
    }

    async activateCommittee(committeeId) {
        if (!confirm('Are you sure you want to activate this committee?')) return;

        try {
            const response = await fetch(`/api/committees/${committeeId}/status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    status: 'active'
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadCommittees();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error activating committee:', error);
            showToast('Error activating committee', 'error');
        }
    }

    async deactivateCommittee(committeeId) {
        if (!confirm('Are you sure you want to deactivate this committee?')) return;

        try {
            const response = await fetch(`/api/committees/${committeeId}/status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    status: 'inactive'
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadCommittees();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error deactivating committee:', error);
            showToast('Error deactivating committee', 'error');
        }
    }

    showCreateModal() {
        const modal = document.getElementById('committeeModal');
        if (!modal) return;

        document.getElementById('committeeForm').reset();
        document.getElementById('committeeForm').removeAttribute('data-committee-id');
        document.querySelector('#committeeModal .modal-title').textContent = 'Create Committee';
        modal.classList.remove('hidden');
    }

    showEditModal(committee) {
        const modal = document.getElementById('committeeModal');
        if (!modal) return;

        const form = document.getElementById('committeeForm');
        form.setAttribute('data-committee-id', committee.id);
        
        // Populate form fields
        Object.keys(committee).forEach(key => {
            const input = form.elements[key];
            if (input) {
                input.value = committee[key];
            }
        });

        document.querySelector('#committeeModal .modal-title').textContent = 'Edit Committee';
        modal.classList.remove('hidden');
    }

    showCommitteeDetails(committee) {
        const modal = document.getElementById('committeeDetailsModal');
        if (!modal) return;

        modal.querySelector('.committee-name').textContent = committee.name;
        modal.querySelector('.committee-type').textContent = committee.type_label;
        modal.querySelector('.committee-status').textContent = committee.status_label;
        modal.querySelector('.committee-description').textContent = committee.description || 'No description available';
        modal.querySelector('.committee-start-date').textContent = formatDate(committee.start_date);
        modal.querySelector('.committee-end-date').textContent = committee.end_date ? formatDate(committee.end_date) : 'N/A';
        modal.querySelector('.committee-member-count').textContent = committee.member_count;

        // Render members list
        const membersList = modal.querySelector('.members-list');
        membersList.innerHTML = committee.members.map(member => `
            <div class="member-item">
                <div class="member-info">
                    <h4>${member.full_name}</h4>
                    <p>${member.email}</p>
                </div>
                <div class="member-role">
                    <span class="role-badge ${member.pivot.role}">${member.pivot.role}</span>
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
        this.loadCommittees();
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
        day: 'numeric'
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

// Initialize committee management
const committeeManagement = new CommitteeManagement(); 