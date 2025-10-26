document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    if (!localStorage.getItem('auth_token')) {
        window.location.href = 'login.html';
        return;
    }

    // Initialize variables
    let currentPage = 1;
    let totalPages = 1;
    let selectedUserId = null;
    let filters = {
        status: '',
        role: '',
        sortBy: 'name',
        search: ''
    };

    // DOM Elements
    const userSearch = document.getElementById('userSearch');
    const statusFilter = document.getElementById('statusFilter');
    const roleFilter = document.getElementById('roleFilter');
    const sortBy = document.getElementById('sortBy');
    const selectAll = document.getElementById('selectAll');
    const usersTableBody = document.getElementById('usersTableBody');
    const prevPageBtn = document.getElementById('prevPage');
    const nextPageBtn = document.getElementById('nextPage');
    const currentPageSpan = document.getElementById('currentPage');
    const totalPagesSpan = document.getElementById('totalPages');
    const addUserBtn = document.getElementById('addUserBtn');
    const userModal = document.getElementById('userModal');
    const deleteModal = document.getElementById('deleteModal');
    const userForm = document.getElementById('userForm');

    // Event Listeners
    userSearch.addEventListener('input', debounce(handleSearch, 300));
    statusFilter.addEventListener('change', handleFilterChange);
    roleFilter.addEventListener('change', handleFilterChange);
    sortBy.addEventListener('change', handleFilterChange);
    selectAll.addEventListener('change', handleSelectAll);
    prevPageBtn.addEventListener('click', () => handlePageChange(currentPage - 1));
    nextPageBtn.addEventListener('click', () => handlePageChange(currentPage + 1));
    addUserBtn.addEventListener('click', () => showUserModal());
    userForm.addEventListener('submit', handleUserSubmit);

    // Close modal buttons
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            userModal.classList.remove('show');
            deleteModal.classList.remove('show');
        });
    });

    // Cancel buttons
    document.getElementById('cancelBtn').addEventListener('click', () => {
        userModal.classList.remove('show');
    });

    document.getElementById('cancelDelete').addEventListener('click', () => {
        deleteModal.classList.remove('show');
    });

    // Load initial data
    loadUsers();

    // Functions
    async function loadUsers() {
        try {
            const queryParams = new URLSearchParams({
                page: currentPage,
                ...filters
            });

            const response = await fetch(`/api/admin/users?${queryParams}`, {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to load users');
            }

            const data = await response.json();
            renderUsers(data.users);
            updatePagination(data.meta);
        } catch (error) {
            console.error('Error loading users:', error);
            showError('Failed to load users. Please try again later.');
        }
    }

    function renderUsers(users) {
        usersTableBody.innerHTML = '';
        
        users.forEach(user => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="user-checkbox" value="${user.id}">
                </td>
                <td>${user.first_name} ${user.last_name}</td>
                <td>${user.email}</td>
                <td>${user.role}</td>
                <td>
                    <span class="status-badge ${user.status}">${user.status}</span>
                </td>
                <td>${formatDate(user.created_at)}</td>
                <td>${formatDate(user.last_login)}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action edit" onclick="editUser(${user.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action delete" onclick="deleteUser(${user.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            usersTableBody.appendChild(tr);
        });
    }

    function updatePagination(meta) {
        currentPage = meta.current_page;
        totalPages = meta.last_page;
        
        currentPageSpan.textContent = currentPage;
        totalPagesSpan.textContent = totalPages;
        
        prevPageBtn.disabled = currentPage === 1;
        nextPageBtn.disabled = currentPage === totalPages;
    }

    function handleSearch() {
        filters.search = userSearch.value;
        currentPage = 1;
        loadUsers();
    }

    function handleFilterChange() {
        filters.status = statusFilter.value;
        filters.role = roleFilter.value;
        filters.sortBy = sortBy.value;
        currentPage = 1;
        loadUsers();
    }

    function handleSelectAll() {
        const checkboxes = document.querySelectorAll('.user-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAll.checked;
        });
    }

    function handlePageChange(page) {
        if (page >= 1 && page <= totalPages) {
            currentPage = page;
            loadUsers();
        }
    }

    function showUserModal(user = null) {
        const modalTitle = document.getElementById('modalTitle');
        const passwordGroup = document.querySelector('.password-group');
        
        if (user) {
            modalTitle.textContent = 'Edit User';
            selectedUserId = user.id;
            passwordGroup.style.display = 'none';
            
            // Fill form with user data
            document.getElementById('firstName').value = user.first_name;
            document.getElementById('lastName').value = user.last_name;
            document.getElementById('email').value = user.email;
            document.getElementById('role').value = user.role;
            document.getElementById('status').value = user.status;
        } else {
            modalTitle.textContent = 'Add New User';
            selectedUserId = null;
            passwordGroup.style.display = 'block';
            userForm.reset();
        }
        
        userModal.classList.add('show');
    }

    async function handleUserSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(userForm);
        const userData = Object.fromEntries(formData.entries());
        
        try {
            const url = selectedUserId 
                ? `/api/admin/users/${selectedUserId}`
                : '/api/admin/users';
            
            const response = await fetch(url, {
                method: selectedUserId ? 'PUT' : 'POST',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(userData)
            });

            if (!response.ok) {
                throw new Error('Failed to save user');
            }

            userModal.classList.remove('show');
            loadUsers();
            showSuccess(selectedUserId ? 'User updated successfully' : 'User created successfully');
        } catch (error) {
            console.error('Error saving user:', error);
            showError('Failed to save user. Please try again.');
        }
    }

    function deleteUser(userId) {
        selectedUserId = userId;
        deleteModal.classList.add('show');
    }

    document.getElementById('confirmDelete').addEventListener('click', async () => {
        try {
            const response = await fetch(`/api/admin/users/${selectedUserId}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to delete user');
            }

            deleteModal.classList.remove('show');
            loadUsers();
            showSuccess('User deleted successfully');
        } catch (error) {
            console.error('Error deleting user:', error);
            showError('Failed to delete user. Please try again.');
        }
    });

    // Utility Functions
    function formatDate(dateString) {
        if (!dateString) return 'Never';
        return new Date(dateString).toLocaleDateString();
    }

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

    function showError(message) {
        // Implement error notification
        console.error(message);
    }

    function showSuccess(message) {
        // Implement success notification
        console.log(message);
    }
}); 