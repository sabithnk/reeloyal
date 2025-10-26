class SectionManagement {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            service_type: '',
            service_type_flag: '',
            is_active: '',
            dine_in_active: ''
        };
        
        this.initializeEventListeners();
        this.loadSections();
    }

    initializeEventListeners() {
        // Search
        document.getElementById('sectionSearch').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadSections();
        });

        // Filters
        document.getElementById('serviceTypeFilter').addEventListener('change', (e) => {
            this.filters.service_type = e.target.value;
            this.currentPage = 1;
            this.loadSections();
        });

        document.getElementById('serviceTypeFlagFilter').addEventListener('change', (e) => {
            this.filters.service_type_flag = e.target.value;
            this.currentPage = 1;
            this.loadSections();
        });

        document.getElementById('isActiveFilter').addEventListener('change', (e) => {
            this.filters.is_active = e.target.value;
            this.currentPage = 1;
            this.loadSections();
        });

        document.getElementById('dineInActiveFilter').addEventListener('change', (e) => {
            this.filters.dine_in_active = e.target.value;
            this.currentPage = 1;
            this.loadSections();
        });

        // Form submission
        document.getElementById('sectionForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveSection();
        });

        // Modal close
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideAllModals();
            });
        });
    }

    async loadSections() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.itemsPerPage,
                ...this.filters
            });

            const response = await fetch(`/api/sections?${queryParams}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();
            this.renderSectionList(data.sections);
            this.updatePagination(data.sections);
        } catch (error) {
            console.error('Error loading sections:', error);
            this.showError('Failed to load sections');
        }
    }

    renderSectionList(sections) {
        const tbody = document.querySelector('#sectionTable tbody');
        tbody.innerHTML = '';

        sections.data.forEach(section => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${section.name}</td>
                <td>${section.service_type}</td>
                <td>${section.service_type_flag}</td>
                <td>
                    <span class="badge ${section.is_active ? 'badge-success' : 'badge-danger'}">
                        ${section.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <span class="badge ${section.dine_in_active ? 'badge-success' : 'badge-danger'}">
                        ${section.dine_in_active ? 'Yes' : 'No'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="sectionManagement.editSection(${section.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="sectionManagement.deleteSection(${section.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                    <button class="btn btn-sm ${section.is_active ? 'btn-warning' : 'btn-success'}" 
                            onclick="sectionManagement.toggleSectionStatus(${section.id}, ${!section.is_active})">
                        <i class="fas fa-${section.is_active ? 'ban' : 'check'}"></i>
                    </button>
                    <button class="btn btn-sm ${section.dine_in_active ? 'btn-warning' : 'btn-success'}" 
                            onclick="sectionManagement.toggleDineInStatus(${section.id})">
                        <i class="fas fa-utensils"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updatePagination(sections) {
        this.totalPages = sections.last_page;
        const pagination = document.querySelector('.pagination');
        pagination.innerHTML = '';

        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${this.currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `
            <a class="page-link" href="#" onclick="sectionManagement.changePage(${this.currentPage - 1})">
                Previous
            </a>
        `;
        pagination.appendChild(prevLi);

        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            const li = document.createElement('li');
            li.className = `page-item ${i === this.currentPage ? 'active' : ''}`;
            li.innerHTML = `
                <a class="page-link" href="#" onclick="sectionManagement.changePage(${i})">
                    ${i}
                </a>
            `;
            pagination.appendChild(li);
        }

        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${this.currentPage === this.totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `
            <a class="page-link" href="#" onclick="sectionManagement.changePage(${this.currentPage + 1})">
                Next
            </a>
        `;
        pagination.appendChild(nextLi);
    }

    changePage(page) {
        if (page < 1 || page > this.totalPages) return;
        this.currentPage = page;
        this.loadSections();
    }

    async saveSection() {
        try {
            const form = document.getElementById('sectionForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const url = this.selectedSection 
                ? `/api/sections/${this.selectedSection}`
                : '/api/sections';
            
            const method = this.selectedSection ? 'PUT' : 'POST';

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
                this.loadSections();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error saving section:', error);
            this.showError('Failed to save section');
        }
    }

    async deleteSection(id) {
        if (!confirm('Are you sure you want to delete this section?')) return;

        try {
            const response = await fetch(`/api/sections/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadSections();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error deleting section:', error);
            this.showError('Failed to delete section');
        }
    }

    async toggleSectionStatus(id, activate) {
        try {
            const response = await fetch(`/api/sections/${id}/${activate ? 'activate' : 'deactivate'}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadSections();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error toggling section status:', error);
            this.showError('Failed to toggle section status');
        }
    }

    async toggleDineInStatus(id) {
        try {
            const response = await fetch(`/api/sections/${id}/toggle-dine-in`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.loadSections();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Error toggling dine-in status:', error);
            this.showError('Failed to toggle dine-in status');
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

// Initialize the section management
const sectionManagement = new SectionManagement(); 