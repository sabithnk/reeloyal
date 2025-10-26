class BusinessManagement {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            business_type: '',
            business_category: '',
            is_verified: '',
            is_active: ''
        };
        this.selectedBusiness = null;
        this.initializeEventListeners();
        this.loadBusinesses();
    }

    initializeEventListeners() {
        // Search
        document.getElementById('businessSearch').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadBusinesses();
        });

        // Filters
        document.getElementById('businessTypeFilter').addEventListener('change', (e) => {
            this.filters.business_type = e.target.value;
            this.currentPage = 1;
            this.loadBusinesses();
        });

        document.getElementById('businessCategoryFilter').addEventListener('change', (e) => {
            this.filters.business_category = e.target.value;
            this.currentPage = 1;
            this.loadBusinesses();
        });

        document.getElementById('isVerifiedFilter').addEventListener('change', (e) => {
            this.filters.is_verified = e.target.value;
            this.currentPage = 1;
            this.loadBusinesses();
        });

        document.getElementById('isActiveFilter').addEventListener('change', (e) => {
            this.filters.is_active = e.target.value;
            this.currentPage = 1;
            this.loadBusinesses();
        });

        // Form submission
        document.getElementById('businessForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveBusiness();
        });

        // Modal close
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideAllModals();
            });
        });

        // Image preview
        document.getElementById('logo').addEventListener('change', (e) => {
            this.previewImage(e.target, 'logoPreview');
        });

        document.getElementById('coverImage').addEventListener('change', (e) => {
            this.previewImage(e.target, 'coverImagePreview');
        });
    }

    async loadBusinesses() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.itemsPerPage,
                ...this.filters
            });

            const response = await fetch(`/api/businesses?${queryParams}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();
            this.renderBusinessList(data.data);
            this.updatePagination(data.data);
        } catch (error) {
            console.error('Error loading businesses:', error);
            this.showError('Failed to load businesses');
        }
    }

    renderBusinessList(businesses) {
        const tbody = document.querySelector('#businessTable tbody');
        tbody.innerHTML = '';

        businesses.data.forEach(business => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${business.logo || '/images/default-logo.png'}" 
                             alt="${business.name}" 
                             class="business-logo mr-2">
                        <div>
                            <div class="font-weight-bold">${business.name}</div>
                            <div class="text-muted small">${business.business_type}</div>
                        </div>
                    </div>
                </td>
                <td>${business.business_category}</td>
                <td>${business.address}, ${business.city}</td>
                <td>
                    <span class="badge ${business.is_verified ? 'badge-success' : 'badge-warning'}">
                        ${business.is_verified ? 'Verified' : 'Unverified'}
                    </span>
                </td>
                <td>
                    <span class="badge ${business.is_active ? 'badge-success' : 'badge-danger'}">
                        ${business.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-primary" onclick="businessManagement.editBusiness(${business.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="businessManagement.deleteBusiness(${business.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                        <button class="btn btn-sm ${business.is_active ? 'btn-warning' : 'btn-success'}" 
                                onclick="businessManagement.toggleBusinessStatus(${business.id}, ${!business.is_active})">
                            <i class="fas fa-${business.is_active ? 'ban' : 'check'}"></i>
                        </button>
                        <button class="btn btn-sm ${business.is_verified ? 'btn-warning' : 'btn-success'}" 
                                onclick="businessManagement.toggleVerificationStatus(${business.id}, ${!business.is_verified})">
                            <i class="fas fa-${business.is_verified ? 'times' : 'check'}"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updatePagination(businesses) {
        this.totalPages = businesses.last_page;
        const pagination = document.querySelector('.pagination');
        pagination.innerHTML = '';

        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${this.currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `
            <a class="page-link" href="#" onclick="businessManagement.changePage(${this.currentPage - 1})">
                Previous
            </a>
        `;
        pagination.appendChild(prevLi);

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            const li = document.createElement('li');
            li.className = `page-item ${i === this.currentPage ? 'active' : ''}`;
            li.innerHTML = `
                <a class="page-link" href="#" onclick="businessManagement.changePage(${i})">
                    ${i}
                </a>
            `;
            pagination.appendChild(li);
        }

        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${this.currentPage === this.totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `
            <a class="page-link" href="#" onclick="businessManagement.changePage(${this.currentPage + 1})">
                Next
            </a>
        `;
        pagination.appendChild(nextLi);
    }

    changePage(page) {
        if (page < 1 || page > this.totalPages) return;
        this.currentPage = page;
        this.loadBusinesses();
    }

    async saveBusiness() {
        try {
            const form = document.getElementById('businessForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            // Handle file uploads
            if (formData.get('logo')) {
                data.logo = formData.get('logo');
            }
            if (formData.get('cover_image')) {
                data.cover_image = formData.get('cover_image');
            }

            const url = this.selectedBusiness 
                ? `/api/businesses/${this.selectedBusiness}`
                : '/api/businesses';
            
            const method = this.selectedBusiness ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.loadBusinesses();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error saving business:', error);
            this.showError('Failed to save business');
        }
    }

    async deleteBusiness(id) {
        if (!confirm('Are you sure you want to delete this business?')) return;

        try {
            const response = await fetch(`/api/businesses/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadBusinesses();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error deleting business:', error);
            this.showError('Failed to delete business');
        }
    }

    async toggleBusinessStatus(id, activate) {
        try {
            const response = await fetch(`/api/businesses/${id}/${activate ? 'activate' : 'deactivate'}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadBusinesses();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error toggling business status:', error);
            this.showError('Failed to toggle business status');
        }
    }

    async toggleVerificationStatus(id, verify) {
        try {
            const response = await fetch(`/api/businesses/${id}/${verify ? 'verify' : 'unverify'}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadBusinesses();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error toggling verification status:', error);
            this.showError('Failed to toggle verification status');
        }
    }

    previewImage(input, previewId) {
        const preview = document.getElementById(previewId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    showSuccess(message) {
        // Implement success notification
        alert(message);
    }

    showError(message) {
        // Implement error notification
        alert(message);
    }

    hideAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }
}

// Initialize the business management
const businessManagement = new BusinessManagement(); 