// Schedule List functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize variables
    let currentPage = 1;
    let selectedSchedules = new Set();
    let filters = {
        search: '',
        type: '',
        status: ''
    };

    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadSchedules();

    // Set up real-time updates
    setupRealTimeUpdates();
});

// Set up event listeners
function setupEventListeners() {
    // Search input
    document.getElementById('searchInput').addEventListener('input', debounce(function(e) {
        filters.search = e.target.value;
        currentPage = 1;
        loadSchedules();
    }, 300));

    // Type filter
    document.getElementById('typeFilter').addEventListener('change', function(e) {
        filters.type = e.target.value;
        currentPage = 1;
        loadSchedules();
    });

    // Status filter
    document.getElementById('statusFilter').addEventListener('change', function(e) {
        filters.status = e.target.value;
        currentPage = 1;
        loadSchedules();
    });

    // Select all checkbox
    document.getElementById('selectAll').addEventListener('change', function(e) {
        const checkboxes = document.querySelectorAll('input[name="schedule_ids[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = e.target.checked;
            if (e.target.checked) {
                selectedSchedules.add(checkbox.value);
            } else {
                selectedSchedules.delete(checkbox.value);
            }
        });
        updateBulkActions();
    });

    // Refresh button
    document.getElementById('refreshBtn').addEventListener('click', function() {
        loadSchedules();
    });

    // Create schedule button
    document.getElementById('createScheduleBtn').addEventListener('click', function() {
        const modal = new bootstrap.Modal(document.getElementById('createScheduleModal'));
        modal.show();
    });

    // Create schedule form submission
    document.getElementById('createScheduleForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {
            name: formData.get('name'),
            type: formData.get('type'),
            frequency: formData.get('frequency'),
            time: formData.get('time'),
            components: formData.getAll('components[]'),
            retention_period: parseInt(formData.get('retention_period')),
            notifications: formData.getAll('notifications[]')
        };
        
        createSchedule(data);
    });

    // Enable selected button
    document.getElementById('enableSelectedBtn').addEventListener('click', function() {
        if (selectedSchedules.size > 0) {
            enableSchedules(Array.from(selectedSchedules));
        }
    });

    // Pause selected button
    document.getElementById('pauseSelectedBtn').addEventListener('click', function() {
        if (selectedSchedules.size > 0) {
            pauseSchedules(Array.from(selectedSchedules));
        }
    });

    // Delete selected button
    document.getElementById('deleteSelectedBtn').addEventListener('click', function() {
        if (selectedSchedules.size > 0) {
            const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            modal.show();
        }
    });

    // Confirm delete button
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        if (selectedSchedules.size > 0) {
            deleteSchedules(Array.from(selectedSchedules));
        }
    });
}

// Load schedules
function loadSchedules() {
    const tableBody = document.getElementById('schedulesTableBody');
    tableBody.innerHTML = '<tr><td colspan="9" class="text-center">Loading...</td></tr>';
    
    const queryParams = new URLSearchParams({
        page: currentPage,
        ...filters
    });

    fetch(`/api/admin/schedules?${queryParams}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderSchedules(data.data);
                renderPagination(data.meta);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading schedules:', error);
            showNotification('Error loading schedules', 'error');
        });
}

// Render schedules
function renderSchedules(schedules) {
    const tableBody = document.getElementById('schedulesTableBody');
    
    if (schedules.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-clock"></i>
                        <h3>No Schedules Found</h3>
                        <p>Create your first schedule to get started</p>
                        <button class="btn btn-primary" id="createFirstScheduleBtn">
                            <i class="fas fa-plus"></i> Create Schedule
                        </button>
                    </div>
                </td>
            </tr>
        `;
        
        document.getElementById('createFirstScheduleBtn').addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('createScheduleModal'));
            modal.show();
        });
        
        return;
    }
    
    tableBody.innerHTML = schedules.map(schedule => `
        <tr>
            <td>
                <input type="checkbox" class="form-check-input" name="schedule_ids[]" value="${schedule.id}">
            </td>
            <td>${schedule.name}</td>
            <td>${formatBackupType(schedule.type)}</td>
            <td>${formatFrequency(schedule.frequency)}</td>
            <td>${formatNextRun(schedule.next_run)}</td>
            <td>
                <span class="status-badge ${schedule.status}">
                    ${formatStatus(schedule.status)}
                </span>
            </td>
            <td>${formatLastRun(schedule.last_run)}</td>
            <td>
                <div class="success-rate">
                    <div class="progress">
                        <div class="progress-bar" style="width: ${schedule.success_rate}%"></div>
                    </div>
                    <span class="percentage">${schedule.success_rate}%</span>
                </div>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewSchedule(${schedule.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-success" onclick="runSchedule(${schedule.id})">
                        <i class="fas fa-play"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning" onclick="pauseSchedule(${schedule.id})">
                        <i class="fas fa-pause"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSchedule(${schedule.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');

    // Add event listeners to checkboxes
    document.querySelectorAll('input[name="schedule_ids[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                selectedSchedules.add(this.value);
            } else {
                selectedSchedules.delete(this.value);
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
                loadSchedules();
            }
        });
    });
}

// Update bulk actions visibility
function updateBulkActions() {
    const bulkActions = document.querySelector('.bulk-actions');
    bulkActions.style.display = selectedSchedules.size > 0 ? 'block' : 'none';
}

// Create schedule
function createSchedule(data) {
    fetch('/api/admin/schedules', {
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
            bootstrap.Modal.getInstance(document.getElementById('createScheduleModal')).hide();
            showNotification('Schedule created successfully', 'success');
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error creating schedule:', error);
        showNotification('Error creating schedule', 'error');
    });
}

// Enable schedules
function enableSchedules(ids) {
    fetch('/api/admin/schedules/enable', {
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
            showNotification('Schedules enabled successfully', 'success');
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error enabling schedules:', error);
        showNotification('Error enabling schedules', 'error');
    });
}

// Pause schedules
function pauseSchedules(ids) {
    fetch('/api/admin/schedules/pause', {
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
            showNotification('Schedules paused successfully', 'success');
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error pausing schedules:', error);
        showNotification('Error pausing schedules', 'error');
    });
}

// Delete schedules
function deleteSchedules(ids) {
    fetch('/api/admin/schedules/delete', {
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
            showNotification('Schedules deleted successfully', 'success');
            selectedSchedules.clear();
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting schedules:', error);
        showNotification('Error deleting schedules', 'error');
    });
}

// View schedule details
function viewSchedule(id) {
    window.location.href = `/admin/schedules/${id}`;
}

// Run schedule
function runSchedule(id) {
    fetch(`/api/admin/schedules/${id}/run`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Schedule started successfully', 'success');
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error running schedule:', error);
        showNotification('Error running schedule', 'error');
    });
}

// Pause schedule
function pauseSchedule(id) {
    fetch(`/api/admin/schedules/${id}/pause`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Schedule paused successfully', 'success');
            loadSchedules();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error pausing schedule:', error);
        showNotification('Error pausing schedule', 'error');
    });
}

// Delete schedule
function deleteSchedule(id) {
    if (confirm('Are you sure you want to delete this schedule?')) {
        fetch(`/api/admin/schedules/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Schedule deleted successfully', 'success');
                loadSchedules();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting schedule:', error);
            showNotification('Error deleting schedule', 'error');
        });
    }
}

// Set up real-time updates
function setupRealTimeUpdates() {
    const ws = new WebSocket('ws://' + window.location.host + '/ws/schedule');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        switch (data.type) {
            case 'schedule_created':
            case 'schedule_updated':
            case 'schedule_deleted':
            case 'schedule_status_changed':
                loadSchedules();
                showNotification(data.message, 'success');
                break;
                
            case 'schedule_failed':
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

function formatFrequency(frequency) {
    const frequencies = {
        'daily': 'Daily',
        'weekly': 'Weekly',
        'monthly': 'Monthly'
    };
    
    return frequencies[frequency] || frequency;
}

function formatStatus(status) {
    const statuses = {
        'active': 'Active',
        'paused': 'Paused',
        'disabled': 'Disabled'
    };
    
    return statuses[status] || status;
}

function formatNextRun(nextRun) {
    if (!nextRun) return 'N/A';
    
    const date = new Date(nextRun);
    const now = new Date();
    
    if (date < now) {
        return 'Overdue';
    }
    
    const diff = date - now;
    const hours = Math.floor(diff / (1000 * 60 * 60));
    
    if (hours < 24) {
        return `In ${hours} hours`;
    }
    
    return date.toLocaleString();
}

function formatLastRun(lastRun) {
    if (!lastRun) return 'Never';
    
    const date = new Date(lastRun);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) { // Less than 1 minute
        return 'Just now';
    } else if (diff < 3600000) { // Less than 1 hour
        const minutes = Math.floor(diff / 60000);
        return `${minutes} minutes ago`;
    } else if (diff < 86400000) { // Less than 1 day
        const hours = Math.floor(diff / 3600000);
        return `${hours} hours ago`;
    } else {
        return date.toLocaleString();
    }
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