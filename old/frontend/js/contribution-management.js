class ContributionManagement {
    constructor() {
        this.contributions = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            type: '',
            status: '',
            payment_method: '',
            start_date: '',
            end_date: '',
            search: ''
        };
        this.sortBy = 'created_at';
        this.sortOrder = 'desc';
        
        this.initializeEventListeners();
        this.loadContributions();
        this.loadContributionStats();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('contributionTypeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadContributions();
        });

        document.getElementById('contributionStatusFilter')?.addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadContributions();
        });

        document.getElementById('contributionPaymentMethodFilter')?.addEventListener('change', (e) => {
            this.filters.payment_method = e.target.value;
            this.currentPage = 1;
            this.loadContributions();
        });

        document.getElementById('contributionDateRange')?.addEventListener('change', (e) => {
            const [start, end] = e.target.value.split(' - ');
            this.filters.start_date = start;
            this.filters.end_date = end;
            this.currentPage = 1;
            this.loadContributions();
        });

        document.getElementById('contributionSearch')?.addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadContributions();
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
                this.loadContributions();
            });
        });

        // Form submission listeners
        document.getElementById('contributionForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleContributionSubmit();
        });

        // Modal listeners
        document.getElementById('createContributionBtn')?.addEventListener('click', () => {
            this.showCreateModal();
        });

        // Close modal listeners
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.hideModals();
            });
        });

        // Add contribution form submission
        $('#addContributionForm').on('submit', (e) => this.handleAddContribution(e));

        // Filter form submission
        $('#filterForm').on('submit', (e) => this.handleFilter(e));

        // Export button click
        $('#exportContributions').on('click', () => this.exportContributions());

        // Status change handlers
        $('.status-change-btn').on('click', (e) => this.handleStatusChange(e));

        // Receipt upload handler
        $('#receiptUpload').on('change', (e) => this.handleReceiptUpload(e));
    }

    async loadContributions() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                type: this.filters.type,
                status: this.filters.status,
                payment_method: this.filters.payment_method,
                start_date: this.filters.start_date,
                end_date: this.filters.end_date,
                search: this.filters.search,
                sort_by: this.sortBy,
                sort_order: this.sortOrder
            });

            const response = await fetch(`/api/contributions?${queryParams}`);
            const data = await response.json();

            if (data.status === 'success') {
                this.contributions = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderContributions();
                this.renderPagination();
            }
        } catch (error) {
            console.error('Error loading contributions:', error);
            showToast('Error loading contributions', 'error');
        }
    }

    async loadContributionStats() {
        try {
            const response = await fetch('/api/contributions/stats');
            const data = await response.json();

            if (data.status === 'success') {
                this.renderContributionStats(data.data);
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }

    renderContributions() {
        const container = document.getElementById('contributionsContainer');
        if (!container) return;

        container.innerHTML = this.contributions.map(contribution => `
            <div class="contribution-card" data-contribution-id="${contribution.id}">
                <div class="contribution-header">
                    <div class="contribution-info">
                        <h3>${contribution.member.full_name}</h3>
                        <p class="contribution-type">${contribution.type_label}</p>
                    </div>
                    <span class="status-badge ${contribution.status}">${contribution.status_label}</span>
                </div>
                <div class="contribution-details">
                    <div class="contribution-amount">
                        <span class="amount">${formatCurrency(contribution.amount)}</span>
                        <span class="payment-method">${contribution.payment_method_label}</span>
                    </div>
                    <div class="contribution-meta">
                        <p><i class="fas fa-calendar"></i> ${formatDate(contribution.payment_date)}</p>
                        ${contribution.payment_reference ? `
                            <p><i class="fas fa-hashtag"></i> ${contribution.payment_reference}</p>
                        ` : ''}
                    </div>
                    ${contribution.notes ? `
                        <p class="contribution-notes">${contribution.notes}</p>
                    ` : ''}
                </div>
                <div class="contribution-actions">
                    <button class="btn btn-primary" onclick="contributionManagement.viewContribution(${contribution.id})">
                        View Details
                    </button>
                    <button class="btn btn-secondary" onclick="contributionManagement.editContribution(${contribution.id})">
                        Edit
                    </button>
                    ${contribution.status === 'pending' ? `
                        <button class="btn btn-success" onclick="contributionManagement.completeContribution(${contribution.id})">
                            Mark as Completed
                        </button>
                        <button class="btn btn-danger" onclick="contributionManagement.failContribution(${contribution.id})">
                            Mark as Failed
                        </button>
                    ` : ''}
                    ${contribution.status === 'completed' ? `
                        <button class="btn btn-warning" onclick="contributionManagement.refundContribution(${contribution.id})">
                            Refund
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
                onclick="contributionManagement.changePage(${this.currentPage - 1})">
                Previous
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            html += `
                <button class="btn btn-sm ${i === this.currentPage ? 'active' : ''}"
                    onclick="contributionManagement.changePage(${i})">
                    ${i}
                </button>
            `;
        }

        // Next button
        html += `
            <button class="btn btn-sm"
                ${this.currentPage === this.totalPages ? 'disabled' : ''}
                onclick="contributionManagement.changePage(${this.currentPage + 1})">
                Next
            </button>
        `;

        html += '</div>';
        container.innerHTML = html;
    }

    async handleContributionSubmit() {
        const form = document.getElementById('contributionForm');
        const formData = new FormData(form);
        const contributionId = formData.get('contribution_id');

        try {
            const response = await fetch(`/api/contributions${contributionId ? `/${contributionId}` : ''}`, {
                method: contributionId ? 'PUT' : 'POST',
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
                this.loadContributions();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting contribution:', error);
            showToast('Error submitting contribution', 'error');
        }
    }

    async viewContribution(contributionId) {
        try {
            const response = await fetch(`/api/contributions/${contributionId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const contribution = data.data;
                this.showContributionDetails(contribution);
            }
        } catch (error) {
            console.error('Error loading contribution details:', error);
            showToast('Error loading contribution details', 'error');
        }
    }

    async editContribution(contributionId) {
        try {
            const response = await fetch(`/api/contributions/${contributionId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const contribution = data.data;
                this.showEditModal(contribution);
            }
        } catch (error) {
            console.error('Error loading contribution details:', error);
            showToast('Error loading contribution details', 'error');
        }
    }

    async completeContribution(contributionId) {
        if (!confirm('Are you sure you want to mark this contribution as completed?')) return;

        try {
            const response = await fetch(`/api/contributions/${contributionId}/complete`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadContributions();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error completing contribution:', error);
            showToast('Error completing contribution', 'error');
        }
    }

    async failContribution(contributionId) {
        if (!confirm('Are you sure you want to mark this contribution as failed?')) return;

        try {
            const response = await fetch(`/api/contributions/${contributionId}/fail`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadContributions();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error failing contribution:', error);
            showToast('Error failing contribution', 'error');
        }
    }

    async refundContribution(contributionId) {
        if (!confirm('Are you sure you want to refund this contribution?')) return;

        try {
            const response = await fetch(`/api/contributions/${contributionId}/refund`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast(data.message, 'success');
                this.loadContributions();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error refunding contribution:', error);
            showToast('Error refunding contribution', 'error');
        }
    }

    showCreateModal() {
        const modal = document.getElementById('contributionModal');
        if (!modal) return;

        document.getElementById('contributionForm').reset();
        document.getElementById('contributionForm').removeAttribute('data-contribution-id');
        document.querySelector('#contributionModal .modal-title').textContent = 'Create Contribution';
        modal.classList.remove('hidden');
    }

    showEditModal(contribution) {
        const modal = document.getElementById('contributionModal');
        if (!modal) return;

        const form = document.getElementById('contributionForm');
        form.setAttribute('data-contribution-id', contribution.id);
        
        // Populate form fields
        Object.keys(contribution).forEach(key => {
            const input = form.elements[key];
            if (input) {
                input.value = contribution[key];
            }
        });

        document.querySelector('#contributionModal .modal-title').textContent = 'Edit Contribution';
        modal.classList.remove('hidden');
    }

    showContributionDetails(contribution) {
        const modal = document.getElementById('contributionDetailsModal');
        if (!modal) return;

        modal.querySelector('.contribution-member').textContent = contribution.member.full_name;
        modal.querySelector('.contribution-type').textContent = contribution.type_label;
        modal.querySelector('.contribution-status').textContent = contribution.status_label;
        modal.querySelector('.contribution-amount').textContent = formatCurrency(contribution.amount);
        modal.querySelector('.contribution-payment-method').textContent = contribution.payment_method_label;
        modal.querySelector('.contribution-payment-date').textContent = formatDate(contribution.payment_date);
        modal.querySelector('.contribution-payment-reference').textContent = contribution.payment_reference || 'N/A';
        modal.querySelector('.contribution-notes').textContent = contribution.notes || 'No notes available';
        modal.querySelector('.contribution-created-by').textContent = contribution.creator.name;
        modal.querySelector('.contribution-created-at').textContent = formatDate(contribution.created_at);
        modal.querySelector('.contribution-updated-by').textContent = contribution.updater ? contribution.updater.name : 'N/A';
        modal.querySelector('.contribution-updated-at').textContent = contribution.updated_at ? formatDate(contribution.updated_at) : 'N/A';

        modal.classList.remove('hidden');
    }

    hideModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.add('hidden');
        });
    }

    changePage(page) {
        this.currentPage = page;
        this.loadContributions();
    }

    async handleAddContribution(e) {
        e.preventDefault();
        const formData = new FormData(e.target);

        try {
            const response = await fetch('/api/contributions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            const data = await response.json();

            if (data.status === 'success') {
                this.showSuccess('Contribution added successfully');
                this.loadContributions();
                $('#addContributionModal').modal('hide');
                e.target.reset();
            } else {
                this.showError(data.message || 'Failed to add contribution');
            }
        } catch (error) {
            this.showError('Error adding contribution');
            console.error('Error:', error);
        }
    }

    async handleFilter(e) {
        e.preventDefault();
        const formData = new FormData(e.target);
        const filters = Object.fromEntries(formData);
        await this.loadContributions(filters);
    }

    async handleStatusChange(e) {
        const contributionId = $(e.target).data('id');
        const newStatus = $(e.target).data('status');
        const endpoint = `/api/contributions/${contributionId}/${newStatus}`;

        try {
            const response = await fetch(endpoint, {
                method: 'PUT',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                this.showSuccess(`Contribution marked as ${newStatus}`);
                this.loadContributions();
            } else {
                this.showError(data.message || 'Failed to update status');
            }
        } catch (error) {
            this.showError('Error updating status');
            console.error('Error:', error);
        }
    }

    async handleReceiptUpload(e) {
        const contributionId = $(e.target).data('id');
        const file = e.target.files[0];
        const formData = new FormData();
        formData.append('receipt', file);

        try {
            const response = await fetch(`/api/contributions/${contributionId}/receipt`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formData
            });

            const data = await response.json();

            if (data.status === 'success') {
                this.showSuccess('Receipt uploaded successfully');
                this.loadContributions();
            } else {
                this.showError(data.message || 'Failed to upload receipt');
            }
        } catch (error) {
            this.showError('Error uploading receipt');
            console.error('Error:', error);
        }
    }

    async exportContributions() {
        try {
            const response = await fetch('/api/contributions/export');
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'contributions.csv';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
        } catch (error) {
            this.showError('Error exporting contributions');
            console.error('Error:', error);
        }
    }

    renderContributionStats(stats) {
        // Update summary cards
        $('#totalContributions').text(stats.total_contributions);
        $('#totalAmount').text(`$${stats.total_amount}`);
        $('#pendingContributions').text(stats.pending_contributions);
        $('#completedContributions').text(stats.completed_contributions);

        // Update charts if they exist
        if (typeof Chart !== 'undefined') {
            this.updateContributionCharts(stats);
        }
    }

    getStatusBadgeClass(status) {
        const classes = {
            'pending': 'warning',
            'completed': 'success',
            'failed': 'danger',
            'refunded': 'info'
        };
        return classes[status] || 'secondary';
    }

    showSuccess(message) {
        // Implement your preferred notification system
        alert(message); // Replace with a better notification system
    }

    showError(message) {
        // Implement your preferred notification system
        alert(message); // Replace with a better notification system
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

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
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

// Initialize contribution management
const contributionManagement = new ContributionManagement(); 