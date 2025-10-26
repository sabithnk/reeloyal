// User Management
class UserManagement {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            status: '',
            role: ''
        };
        
        this.initializeEventListeners();
        this.loadUsers();
    }

    // Initialize event listeners
    initializeEventListeners() {
        // Add user button
        document.getElementById('addUserBtn').addEventListener('click', () => this.showUserModal());

        // Search input
        document.getElementById('searchInput').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadUsers();
        });

        // Status filter
        document.getElementById('statusFilter').addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadUsers();
        });

        // Role filter
        document.getElementById('roleFilter').addEventListener('change', (e) => {
            this.filters.role = e.target.value;
            this.currentPage = 1;
            this.loadUsers();
        });

        // Reset filters
        document.getElementById('resetFilters').addEventListener('click', () => {
            this.filters = {
                search: '',
                status: '',
                role: ''
            };
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = '';
            document.getElementById('roleFilter').value = '';
            this.currentPage = 1;
            this.loadUsers();
        });

        // Pagination
        document.getElementById('prevPage').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadUsers();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.loadUsers();
            }
        });

        // Select all checkbox
        document.getElementById('selectAll').addEventListener('change', (e) => {
            const checkboxes = document.querySelectorAll('tbody input[type="checkbox"]');
            checkboxes.forEach(checkbox => checkbox.checked = e.target.checked);
        });

        // User form submission
        document.getElementById('userForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveUser();
        });

        // Modal close buttons
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => this.hideModals());
        });

        // Cancel buttons
        document.getElementById('cancelBtn').addEventListener('click', () => this.hideModals());
        document.getElementById('cancelDelete').addEventListener('click', () => this.hideModals());
    }

    // Load users
    async loadUsers() {
        try {
            const response = await fetch(`/api/admin/users?page=${this.currentPage}&per_page=${this.itemsPerPage}&${new URLSearchParams(this.filters)}`);
            const data = await response.json();

            if (data.success) {
                this.renderUsers(data.data);
                this.updatePagination(data.meta);
            } else {
                this.showError('Error loading users: ' + data.message);
            }
        } catch (error) {
            this.showError('Error loading users: ' + error.message);
        }
    }

    // Render users table
    renderUsers(users) {
        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = '';

        users.forEach(user => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" value="${user.id}">
                </td>
                <td>${user.name}</td>
                <td>${user.email}</td>
                <td>${user.phone}</td>
                <td>${user.role}</td>
                <td>
                    <span class="status-badge status-${user.status}">
                        ${user.status}
                    </span>
                </td>
                <td>${new Date(user.created_at).toLocaleDateString()}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon btn-edit" onclick="userManagement.editUser(${user.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-delete" onclick="userManagement.deleteUser(${user.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Update pagination
    updatePagination(meta) {
        this.totalPages = meta.last_page;
        document.getElementById('pageInfo').textContent = `Page ${meta.current_page} of ${meta.last_page}`;
        
        document.getElementById('prevPage').disabled = meta.current_page === 1;
        document.getElementById('nextPage').disabled = meta.current_page === meta.last_page;
    }

    // Show user modal
    showUserModal(userId = null) {
        const modal = document.getElementById('userModal');
        const form = document.getElementById('userForm');
        const title = document.getElementById('modalTitle');

        if (userId) {
            title.textContent = 'Edit User';
            this.loadUserData(userId);
        } else {
            title.textContent = 'Add New User';
            form.reset();
        }

        modal.classList.add('active');
    }

    // Load user data for editing
    async loadUserData(userId) {
        try {
            const response = await fetch(`/api/admin/users/${userId}`);
            const data = await response.json();

            if (data.success) {
                const user = data.data;
                const form = document.getElementById('userForm');
                
                form.name.value = user.name;
                form.email.value = user.email;
                form.phone.value = user.phone;
                form.role.value = user.role;
                form.status.value = user.status;
                form.password.value = '';
            } else {
                this.showError('Error loading user data: ' + data.message);
            }
        } catch (error) {
            this.showError('Error loading user data: ' + error.message);
        }
    }

    // Save user
    async saveUser() {
        const form = document.getElementById('userForm');
        const formData = new FormData(form);
        const userId = form.dataset.userId;

        try {
            const response = await fetch(`/api/admin/users${userId ? `/${userId}` : ''}`, {
                method: userId ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            const data = await response.json();

            if (data.success) {
                this.hideModals();
                this.loadUsers();
                this.showSuccess(userId ? 'User updated successfully' : 'User created successfully');
            } else {
                this.showError('Error saving user: ' + data.message);
            }
        } catch (error) {
            this.showError('Error saving user: ' + error.message);
        }
    }

    // Delete user
    deleteUser(userId) {
        const modal = document.getElementById('deleteModal');
        modal.classList.add('active');

        document.getElementById('confirmDelete').onclick = async () => {
            try {
                const response = await fetch(`/api/admin/users/${userId}`, {
                    method: 'DELETE'
                });

                const data = await response.json();

                if (data.success) {
                    this.hideModals();
                    this.loadUsers();
                    this.showSuccess('User deleted successfully');
                } else {
                    this.showError('Error deleting user: ' + data.message);
                }
            } catch (error) {
                this.showError('Error deleting user: ' + error.message);
            }
        };
    }

    // Hide all modals
    hideModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.remove('active');
        });
    }

    // Show success message
    showSuccess(message) {
        // Implement toast or notification system
        console.log('Success:', message);
    }

    // Show error message
    showError(message) {
        // Implement toast or notification system
        console.error('Error:', message);
    }
}

// Initialize user management
const userManagement = new UserManagement(); 