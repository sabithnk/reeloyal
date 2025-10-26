// Backup List functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize variables
    let currentPage = 1;
    let selectedBackups = new Set();
    let filters = {
        search: '',
        type: '',
        status: ''
    };

    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadBackups();

    // Set up real-time updates
    setupRealTimeUpdates();
});

// Set up event listeners
function setupEventListeners() {
    // Search input
    document.getElementById('searchInput').addEventListener('input', debounce(function(e) {
        filters.search = e.target.value;
        currentPage = 1;
        loadBackups();
    }, 300));

    // Type filter
    document.getElementById('typeFilter').addEventListener('change', function(e) {
        filters.type = e.target.value;
        currentPage = 1;
        loadBackups();
    });

    // Status filter
    document.getElementById('statusFilter').addEventListener('change', function(e) {
        filters.status = e.target.value;
        currentPage = 1;
        loadBackups();
    });

    // Select all checkbox
    document.getElementById('selectAll').addEventListener('change', function(e) {
        const checkboxes = document.querySelectorAll('input[name="backup_ids[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = e.target.checked;
            if (e.target.checked) {
                selectedBackups.add(checkbox.value);
            } else {
                selectedBackups.delete(checkbox.value);
            }
        });
        updateBulkActions();
    });

    // Refresh button
    document.getElementById('refreshBtn').addEventListener('click', function() {
        loadBackups();
    });

    // Create backup button
    document.getElementById('createBackupBtn').addEventListener('click', function() {
        const modal = new bootstrap.Modal(document.getElementById('createBackupModal'));
        modal.show();
    });

    // Create backup form submission
    document.getElementById('createBackupForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        data.components = formData.getAll('components[]');
        
        createBackup(data);
    });

    // Verify selected button
    document.getElementById('verifySelectedBtn').addEventListener('click', function() {
        if (selectedBackups.size > 0) {
            verifyBackups(Array.from(selectedBackups));
        }
    });

    // Delete selected button
    document.getElementById('deleteSelectedBtn').addEventListener('click', function() {
        if (selectedBackups.size > 0) {
            const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            modal.show();
        }
    });

    // Confirm delete button
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        if (selectedBackups.size > 0) {
            deleteBackups(Array.from(selectedBackups));
        }
    });
}

// Load backups
function loadBackups() {
    const tableBody = document.getElementById('backupsTableBody');
    tableBody.innerHTML = '<tr><td colspan="8" class="text-center">Loading...</td></tr>';
    
    const queryParams = new URLSearchParams({
        page: currentPage,
        ...filters
    });

    fetch(`/api/admin/backups?${queryParams}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderBackups(data.data);
                renderPagination(data.meta);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading backups:', error);
            showNotification('Error loading backups', 'error');
        });
}

// Render backups
function renderBackups(backups) {
    const tableBody = document.getElementById('backupsTableBody');
    
    if (backups.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-database"></i>
                        <h3>No Backups Found</h3>
                        <p>Create your first backup to get started</p>
                        <button class="btn btn-primary" id="createFirstBackupBtn">
                            <i class="fas fa-plus"></i> Create Backup
                        </button>
                    </div>
                </td>
            </tr>
        `;
        
        document.getElementById('createFirstBackupBtn').addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('createBackupModal'));
            modal.show();
        });
        
        return;
    }
    
    tableBody.innerHTML = backups.map(backup => `
        <tr>
            <td>
                <input type="checkbox" class="form-check-input" name="backup_ids[]" value="${backup.id}">
            </td>
            <td>${backup.name}</td>
            <td>${formatBackupType(backup.type)}</td>
            <td>${formatBytes(backup.size)}</td>
            <td>
                <span class="status-badge ${backup.status}">
                    ${formatStatus(backup.status)}
                </span>
            </td>
            <td>${formatDate(backup.created_at)}</td>
            <td>
                <span class="verification-badge ${backup.verification_status}">
                    ${formatVerificationStatus(backup.verification_status)}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewBackup(${backup.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-success" onclick="restoreBackup(${backup.id})">
                        <i class="fas fa-undo"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-info" onclick="verifyBackup(${backup.id})">
                        <i class="fas fa-check-circle"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteBackup(${backup.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');

    // Add event listeners to checkboxes
    document.querySelectorAll('input[name="backup_ids[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                selectedBackups.add(this.value);
            } else {
                selectedBackups.delete(this.value);
            }
            updateBulkActions();
        });
    });
}

// Render pagination
function renderPagination(meta) {
    const pagination = document.getElementById('pagination');
    const totalPages = meta.last_page;
    
    let html = '';
    
    // Previous button
    html += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage - 1}">
                <i class="fas fa-chevron-left"></i>
            </a>
        </li>
    `;
    
    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        if (
            i === 1 ||
            i === totalPages ||
            (i >= currentPage - 2 && i <= currentPage + 2)
        ) {
            html += `
                <li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>
            `;
        } else if (
            i === currentPage - 3 ||
            i === currentPage + 3
        ) {
            html += `
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            `;
        }
    }
    
    // Next button
    html += `
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage + 1}">
                <i class="fas fa-chevron-right"></i>
            </a>
        </li>
    `;
    
    pagination.innerHTML = html;
    
    // Add event listeners to pagination links
    pagination.querySelectorAll('.page-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = parseInt(this.dataset.page);
            if (page && page !== currentPage) {
                currentPage = page;
                loadBackups();
            }
        });
    });
}

// Update bulk actions visibility
function updateBulkActions() {
    const bulkActions = document.querySelector('.bulk-actions');
    bulkActions.style.display = selectedBackups.size > 0 ? 'block' : 'none';
}

// Create backup
function createBackup(data) {
    fetch('/api/admin/backups', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createBackupModal')).hide();
            showNotification('Backup created successfully', 'success');
            loadBackups();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error creating backup:', error);
        showNotification('Error creating backup', 'error');
    });
}

// Verify backup
function verifyBackup(id) {
    fetch(`/api/admin/backups/${id}/verify`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Backup verification started', 'success');
            loadBackups();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error verifying backup:', error);
        showNotification('Error verifying backup', 'error');
    });
}

// Verify multiple backups
function verifyBackups(ids) {
    fetch('/api/admin/backups/verify-multiple', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ ids })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Backup verification started', 'success');
            loadBackups();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error verifying backups:', error);
        showNotification('Error verifying backups', 'error');
    });
}

// Delete backup
function deleteBackup(id) {
    if (confirm('Are you sure you want to delete this backup?')) {
        fetch(`/api/admin/backups/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Backup deleted successfully', 'success');
                loadBackups();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting backup:', error);
            showNotification('Error deleting backup', 'error');
        });
    }
}

// Delete multiple backups
function deleteBackups(ids) {
    fetch('/api/admin/backups/delete-multiple', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ ids })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal')).hide();
            showNotification('Backups deleted successfully', 'success');
            selectedBackups.clear();
            loadBackups();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting backups:', error);
        showNotification('Error deleting backups', 'error');
    });
}

// View backup details
function viewBackup(id) {
    window.location.href = `/admin/backups/${id}`;
}

// Restore backup
function restoreBackup(id) {
    if (confirm('Are you sure you want to restore this backup? This will overwrite current data.')) {
        fetch(`/api/admin/backups/${id}/restore`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Backup restoration started', 'success');
                loadBackups();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error restoring backup:', error);
            showNotification('Error restoring backup', 'error');
        });
    }
}

// Set up real-time updates
function setupRealTimeUpdates() {
    const ws = new WebSocket('ws://' + window.location.host + '/ws/backup');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        switch (data.type) {
            case 'backup_created':
            case 'backup_verified':
            case 'backup_restored':
            case 'backup_deleted':
                loadBackups();
                showNotification(data.message, 'success');
                break;
                
            case 'backup_failed':
                showNotification(data.message, 'error');
                break;
        }
    };
    
    ws.onclose = function() {
        // Attempt to reconnect after 5 seconds
        setTimeout(setupRealTimeUpdates, 5000);
    };
}

// Helper functions
function formatBackupType(type) {
    const types = {
        'full': 'Full Backup',
        'incremental': 'Incremental',
        'differential': 'Differential'
    };
    
    return types[type] || type;
}

function formatStatus(status) {
    const statuses = {
        'completed': 'Completed',
        'failed': 'Failed',
        'in_progress': 'In Progress'
    };
    
    return statuses[status] || status;
}

function formatVerificationStatus(status) {
    const statuses = {
        'verified': 'Verified',
        'failed': 'Failed',
        'pending': 'Pending'
    };
    
    return statuses[status] || status;
}

function formatDate(date) {
    return new Date(date).toLocaleString();
}

function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function showNotification(message, type) {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    document.body.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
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