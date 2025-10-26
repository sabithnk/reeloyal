// API Base URL
const API_BASE_URL = '/api';

// Authentication Module
const Auth = {
    getToken() {
        return localStorage.getItem('token');
    },

    setToken(token) {
        localStorage.setItem('token', token);
    },

    removeToken() {
        localStorage.removeItem('token');
    },

    getHeaders() {
        return {
            'Authorization': `Bearer ${this.getToken()}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };
    }
};

// Businesses Module
const Businesses = {
    currentPage: 1,
    itemsPerPage: 10,
    filters: {
        status: 'all',
        category: 'all',
        sortBy: 'name',
        sortOrder: 'asc'
    },

    async loadBusinesses() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.itemsPerPage,
                status: this.filters.status,
                category: this.filters.category,
                sort_by: this.filters.sortBy,
                sort_order: this.filters.sortOrder
            });

            const response = await fetch(`${API_BASE_URL}/businesses?${queryParams}`, {
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to load businesses');
            }

            const data = await response.json();
            this.renderBusinesses(data.data);
            this.renderPagination(data.meta);
        } catch (error) {
            console.error('Error loading businesses:', error);
            this.showError('Failed to load businesses. Please try again.');
        }
    },

    renderBusinesses(businesses) {
        const tbody = document.querySelector('.businesses-table tbody');
        tbody.innerHTML = '';

        businesses.forEach(business => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="business-checkbox" value="${business.id}">
                </td>
                <td>
                    <div class="business-info">
                        <h3>${business.name}</h3>
                        <p>${business.description || 'No description'}</p>
                    </div>
                </td>
                <td>
                    <span class="status-badge ${business.status.toLowerCase()}">
                        ${business.status}
                    </span>
                </td>
                <td>${business.category}</td>
                <td>
                    <span class="revenue">$${business.revenue.toFixed(2)}</span>
                </td>
                <td>
                    <span class="transactions">${business.transactions_count}</span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action edit" onclick="Businesses.editBusiness(${business.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action delete" onclick="Businesses.deleteBusiness(${business.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    },

    renderPagination(meta) {
        const pagination = document.querySelector('.pagination');
        const pageInfo = document.querySelector('.page-info');
        
        // Update page info
        pageInfo.textContent = `Showing ${meta.from} to ${meta.to} of ${meta.total} businesses`;

        // Update pagination buttons
        const prevButton = document.querySelector('.btn-page[data-action="prev"]');
        const nextButton = document.querySelector('.btn-page[data-action="next"]');

        prevButton.disabled = meta.current_page === 1;
        nextButton.disabled = meta.current_page === meta.last_page;

        // Update current page
        this.currentPage = meta.current_page;
    },

    async createBusiness(formData) {
        try {
            const response = await fetch(`${API_BASE_URL}/businesses`, {
                method: 'POST',
                headers: Auth.getHeaders(),
                body: JSON.stringify(formData)
            });

            if (!response.ok) {
                throw new Error('Failed to create business');
            }

            const data = await response.json();
            this.showSuccess('Business created successfully');
            this.closeModal('addBusinessModal');
            this.loadBusinesses();
        } catch (error) {
            console.error('Error creating business:', error);
            this.showError('Failed to create business. Please try again.');
        }
    },

    async updateBusiness(id, formData) {
        try {
            const response = await fetch(`${API_BASE_URL}/businesses/${id}`, {
                method: 'PUT',
                headers: Auth.getHeaders(),
                body: JSON.stringify(formData)
            });

            if (!response.ok) {
                throw new Error('Failed to update business');
            }

            const data = await response.json();
            this.showSuccess('Business updated successfully');
            this.closeModal('editBusinessModal');
            this.loadBusinesses();
        } catch (error) {
            console.error('Error updating business:', error);
            this.showError('Failed to update business. Please try again.');
        }
    },

    async deleteBusiness(id) {
        if (!confirm('Are you sure you want to delete this business?')) {
            return;
        }

        try {
            const response = await fetch(`${API_BASE_URL}/businesses/${id}`, {
                method: 'DELETE',
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to delete business');
            }

            this.showSuccess('Business deleted successfully');
            this.loadBusinesses();
        } catch (error) {
            console.error('Error deleting business:', error);
            this.showError('Failed to delete business. Please try again.');
        }
    },

    async editBusiness(id) {
        try {
            const response = await fetch(`${API_BASE_URL}/businesses/${id}`, {
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to load business details');
            }

            const business = await response.json();
            this.populateEditForm(business);
            this.openModal('editBusinessModal');
        } catch (error) {
            console.error('Error loading business details:', error);
            this.showError('Failed to load business details. Please try again.');
        }
    },

    populateEditForm(business) {
        const form = document.querySelector('#editBusinessForm');
        form.querySelector('[name="name"]').value = business.name;
        form.querySelector('[name="description"]').value = business.description || '';
        form.querySelector('[name="category"]').value = business.category;
        form.querySelector('[name="status"]').value = business.status;
        form.dataset.businessId = business.id;
    },

    // Modal Management
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('show');
    },

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
    },

    // Filter Management
    updateFilters() {
        this.filters.status = document.querySelector('[name="status"]').value;
        this.filters.category = document.querySelector('[name="category"]').value;
        this.filters.sortBy = document.querySelector('[name="sort_by"]').value;
        this.filters.sortOrder = document.querySelector('[name="sort_order"]').value;
        this.currentPage = 1;
        this.loadBusinesses();
    },

    // Notification Management
    showSuccess(message) {
        // Implement your success notification here
        alert(message); // Replace with a proper notification system
    },

    showError(message) {
        // Implement your error notification here
        alert(message); // Replace with a proper notification system
    }
};

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    // Load initial data
    Businesses.loadBusinesses();

    // Filter change events
    document.querySelectorAll('.filters select').forEach(select => {
        select.addEventListener('change', () => Businesses.updateFilters());
    });

    // Pagination events
    document.querySelector('.btn-page[data-action="prev"]').addEventListener('click', () => {
        if (Businesses.currentPage > 1) {
            Businesses.currentPage--;
            Businesses.loadBusinesses();
        }
    });

    document.querySelector('.btn-page[data-action="next"]').addEventListener('click', () => {
        Businesses.currentPage++;
        Businesses.loadBusinesses();
    });

    // Form submissions
    document.getElementById('addBusinessForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData.entries());
        Businesses.createBusiness(data);
    });

    document.getElementById('editBusinessForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData.entries());
        const businessId = e.target.dataset.businessId;
        Businesses.updateBusiness(businessId, data);
    });

    // Modal close buttons
    document.querySelectorAll('.close-modal').forEach(button => {
        button.addEventListener('click', () => {
            const modal = button.closest('.modal');
            modal.classList.remove('show');
        });
    });

    // Add new business button
    document.querySelector('.btn-add-business').addEventListener('click', () => {
        Businesses.openModal('addBusinessModal');
    });
}); 