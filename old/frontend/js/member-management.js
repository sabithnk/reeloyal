class MemberManagement {
    constructor() {
        this.members = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            status: '',
            type: '',
            search: ''
        };
        this.sortBy = 'membership_start_date';
        this.sortOrder = 'desc';
        
        this.initializeEventListeners();
        this.loadMembers();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('memberStatusFilter')?.addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadMembers();
        });

        document.getElementById('memberTypeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadMembers();
        });

        document.getElementById('memberSearch')?.addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadMembers();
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
                this.loadMembers();
            });
        });

        // Form submission listeners
        document.getElementById('memberForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleMemberSubmit();
        });

        // Modal listeners
        document.getElementById('createMemberBtn')?.addEventListener('click', () => {
            this.showCreateModal();
        });

        // Close modal listeners
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.hideModals();
            });
        });
    }

    async loadMembers() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                status: this.filters.status,
                type: this.filters.type,
                search: this.filters.search,
                sort_by: this.sortBy,
                sort_order: this.sortOrder
            });

            const response = await fetch(`/api/members?${queryParams}`);
            const data = await response.json();

            if (data.status === 'success') {
                this.members = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderMembers();
                this.renderPagination();
            }
        } catch (error) {
            console.error('Error loading members:', error);
            showToast('Error loading members', 'error');
        }
    }

    renderMembers() {
        const container = document.getElementById('membersContainer');
        if (!container) return;

        container.innerHTML = this.members.map(member => `
            <div class="member-card" data-member-id="${member.id}">
                <div class="member-header">
                    <img src="${member.profile_photo_url}" alt="${member.full_name}" class="member-avatar">
                    <div class="member-info">
                        <h3>${member.full_name}</h3>
                        <p class="member-email">${member.email}</p>
                    </div>
                </div>
                <div class="member-details">
                    <p><i class="fas fa-phone"></i> ${member.phone || 'N/A'}</p>
                    <p><i class="fas fa-map-marker-alt"></i> ${member.city || 'N/A'}, ${member.state || 'N/A'}</p>
                    <p><i class="fas fa-briefcase"></i> ${member.occupation || 'N/A'}</p>
                </div>
                <div class="member-status">
                    <span class="status-badge ${member.membership_status}">${member.membership_status_label}</span>
                    <span class="type-badge ${member.membership_type}">${member.membership_type_label}</span>
                </div>
                <div class="member-actions">
                    <button class="btn btn-primary" onclick="memberManagement.viewMember(${member.id})">
                        View Details
                    </button>
                    <button class="btn btn-secondary" onclick="memberManagement.editMember(${member.id})">
                        Edit
                    </button>
                    ${member.is_active ? `
                        <button class="btn btn-danger" onclick="memberManagement.deactivateMember(${member.id})">
                            Deactivate
                        </button>
                    ` : `
                        <button class="btn btn-success" onclick="memberManagement.activateMember(${member.id})">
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
                onclick="memberManagement.changePage(${this.currentPage - 1})">
                Previous
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            html += `
                <button class="btn btn-sm ${i === this.currentPage ? 'active' : ''}"
                    onclick="memberManagement.changePage(${i})">
                    ${i}
                </button>
            `;
        }

        // Next button
        html += `
            <button class="btn btn-sm"
                ${this.currentPage === this.totalPages ? 'disabled' : ''}
                onclick="memberManagement.changePage(${this.currentPage + 1})">
                Next
            </button>
        `;

        html += '</div>';
        container.innerHTML = html;
    }

    async handleMemberSubmit() {
        const form = document.getElementById('memberForm');
        const formData = new FormData(form);
        const memberId = formData.get('member_id');

        try {
            const response = await fetch(`/api/members${memberId ? `/${memberId}` : ''}`, {
                method: memberId ? 'PUT' : 'POST',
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
                this.loadMembers();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting member:', error);
            showToast('Error submitting member', 'error');
        }
    }

    async viewMember(memberId) {
        try {
            const response = await fetch(`/api/members/${memberId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const member = data.data;
                this.showMemberDetails(member);
            }
        } catch (error) {
            console.error('Error loading member details:', error);
            showToast('Error loading member details', 'error');
        }
    }

    async editMember(memberId) {
        try {
            const response = await fetch(`/api/members/${memberId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const member = data.data;
                this.showEditModal(member);
            }
        } catch (error) {
            console.error('Error loading member details:', error);
            showToast('Error loading member details', 'error');
        }
    }

    async activateMember(memberId) {
        if (!confirm('Are you sure you want to activate this member?')) return;

        try {
            const response = await fetch(`/api/members/${memberId}/status`, {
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
                this.loadMembers();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error activating member:', error);
            showToast('Error activating member', 'error');
        }
    }

    async deactivateMember(memberId) {
        if (!confirm('Are you sure you want to deactivate this member?')) return;

        try {
            const response = await fetch(`/api/members/${memberId}/status`, {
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
                this.loadMembers();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error deactivating member:', error);
            showToast('Error deactivating member', 'error');
        }
    }

    showCreateModal() {
        const modal = document.getElementById('memberModal');
        if (!modal) return;

        document.getElementById('memberForm').reset();
        document.getElementById('memberForm').removeAttribute('data-member-id');
        document.querySelector('#memberModal .modal-title').textContent = 'Create Member';
        modal.classList.remove('hidden');
    }

    showEditModal(member) {
        const modal = document.getElementById('memberModal');
        if (!modal) return;

        const form = document.getElementById('memberForm');
        form.setAttribute('data-member-id', member.id);
        
        // Populate form fields
        Object.keys(member).forEach(key => {
            const input = form.elements[key];
            if (input) {
                input.value = member[key];
            }
        });

        document.querySelector('#memberModal .modal-title').textContent = 'Edit Member';
        modal.classList.remove('hidden');
    }

    showMemberDetails(member) {
        const modal = document.getElementById('memberDetailsModal');
        if (!modal) return;

        modal.querySelector('.member-name').textContent = member.full_name;
        modal.querySelector('.member-email').textContent = member.email;
        modal.querySelector('.member-phone').textContent = member.phone || 'N/A';
        modal.querySelector('.member-address').textContent = 
            `${member.address || 'N/A'}, ${member.city || 'N/A'}, ${member.state || 'N/A'}, ${member.postal_code || 'N/A'}`;
        modal.querySelector('.member-occupation').textContent = member.occupation || 'N/A';
        modal.querySelector('.member-company').textContent = member.company || 'N/A';
        modal.querySelector('.member-position').textContent = member.position || 'N/A';
        modal.querySelector('.member-bio').textContent = member.bio || 'N/A';
        modal.querySelector('.member-status').textContent = member.membership_status_label;
        modal.querySelector('.member-type').textContent = member.membership_type_label;
        modal.querySelector('.member-start-date').textContent = formatDate(member.membership_start_date);
        modal.querySelector('.member-end-date').textContent = member.membership_end_date ? formatDate(member.membership_end_date) : 'N/A';

        // Render committees list
        const committeesList = modal.querySelector('.committees-list');
        committeesList.innerHTML = member.committees.map(committee => `
            <div class="committee-item">
                <h4>${committee.name}</h4>
                <p>${committee.pivot.role}</p>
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
        this.loadMembers();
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

// Initialize member management
const memberManagement = new MemberManagement(); 