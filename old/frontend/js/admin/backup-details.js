// Backup Details functionality
document.addEventListener('DOMContentLoaded', function() {
    // Get backup ID from URL
    const backupId = window.location.pathname.split('/').pop();
    
    // Load backup details
    loadBackupDetails(backupId);
    
    // Set up event listeners
    setupEventListeners(backupId);
    
    // Set up real-time updates
    setupRealTimeUpdates(backupId);
});

// Load backup details
function loadBackupDetails(backupId) {
    fetch(`/api/admin/backups/${backupId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateBackupInfo(data.data);
                updateComponentsList(data.data.components);
                updateVerificationDetails(data.data.verification);
                updateRelatedBackups(data.data.related_backups);
                updateRestoreHistory(data.data.restore_history);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading backup details:', error);
            showNotification('Error loading backup details', 'error');
        });
}

// Update backup information
function updateBackupInfo(backup) {
    document.getElementById('backupName').textContent = backup.name;
    document.getElementById('backupType').textContent = formatBackupType(backup.type);
    document.getElementById('backupSize').textContent = formatBytes(backup.size);
    document.getElementById('backupStatus').innerHTML = `
        <span class="status-badge ${backup.status}">
            ${formatStatus(backup.status)}
        </span>
    `;
    document.getElementById('backupCreated').textContent = formatDate(backup.created_at);
    document.getElementById('backupDuration').textContent = formatDuration(backup.duration);
    document.getElementById('backupVerification').innerHTML = `
        <span class="verification-badge ${backup.verification_status}">
            ${formatVerificationStatus(backup.verification_status)}
        </span>
    `;
}

// Update components list
function updateComponentsList(components) {
    const componentsList = document.getElementById('componentsList');
    componentsList.innerHTML = components.map(component => `
        <div class="component-item">
            <i class="fas ${getComponentIcon(component.type)}"></i>
            <div class="component-info">
                <div class="component-name">${formatComponentType(component.type)}</div>
                <div class="component-size">${formatBytes(component.size)}</div>
            </div>
        </div>
    `).join('');
}

// Update verification details
function updateVerificationDetails(verification) {
    const verificationDetails = document.getElementById('verificationDetails');
    
    if (!verification) {
        verificationDetails.innerHTML = `
            <div class="verification-item">
                <div class="verification-status pending">
                    <i class="fas fa-clock"></i>
                    <span>Verification not performed</span>
                </div>
            </div>
        `;
        return;
    }
    
    verificationDetails.innerHTML = `
        <div class="verification-item">
            <h5>Overall Status</h5>
            <div class="verification-status ${verification.status}">
                <i class="fas ${getVerificationIcon(verification.status)}"></i>
                <span>${formatVerificationStatus(verification.status)}</span>
            </div>
            <div class="verification-details-list">
                <li>
                    <span>Verification Date</span>
                    <span>${formatDate(verification.verified_at)}</span>
                </li>
                <li>
                    <span>Duration</span>
                    <span>${formatDuration(verification.duration)}</span>
                </li>
            </div>
        </div>
        <div class="verification-item">
            <h5>Component Verification</h5>
            <div class="verification-details-list">
                ${Object.entries(verification.components).map(([type, status]) => `
                    <li>
                        <span>${formatComponentType(type)}</span>
                        <span class="verification-status ${status}">
                            ${formatVerificationStatus(status)}
                        </span>
                    </li>
                `).join('')}
            </div>
        </div>
        <div class="verification-item">
            <h5>Verification Details</h5>
            <div class="verification-details-list">
                ${Object.entries(verification.details).map(([key, value]) => `
                    <li>
                        <span>${formatDetailKey(key)}</span>
                        <span>${formatDetailValue(value)}</span>
                    </li>
                `).join('')}
            </div>
        </div>
    `;
}

// Update related backups
function updateRelatedBackups(relatedBackups) {
    const tableBody = document.getElementById('relatedBackupsTable');
    
    if (relatedBackups.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center">No related backups found</td>
            </tr>
        `;
        return;
    }
    
    tableBody.innerHTML = relatedBackups.map(backup => `
        <tr>
            <td>${backup.name}</td>
            <td>${formatBackupType(backup.type)}</td>
            <td>${formatDate(backup.created_at)}</td>
            <td>
                <span class="status-badge ${backup.status}">
                    ${formatStatus(backup.status)}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <a href="/admin/backups/${backup.id}" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye"></i>
                    </a>
                    <button class="btn btn-sm btn-outline-success" onclick="restoreBackup(${backup.id})">
                        <i class="fas fa-undo"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Update restore history
function updateRestoreHistory(history) {
    const tableBody = document.getElementById('restoreHistoryTable');
    
    if (history.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center">No restore history found</td>
            </tr>
        `;
        return;
    }
    
    tableBody.innerHTML = history.map(restore => `
        <tr>
            <td>${formatDate(restore.restored_at)}</td>
            <td>
                <span class="status-badge ${restore.status}">
                    ${formatStatus(restore.status)}
                </span>
            </td>
            <td>${restore.components.join(', ')}</td>
            <td>${formatDuration(restore.duration)}</td>
            <td>
                <button class="btn btn-sm btn-outline-info" onclick="showRestoreDetails(${restore.id})">
                    <i class="fas fa-info-circle"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

// Set up event listeners
function setupEventListeners(backupId) {
    // Verify backup button
    document.getElementById('verifyBackupBtn').addEventListener('click', function() {
        verifyBackup(backupId);
    });

    // Restore backup button
    document.getElementById('restoreBackupBtn').addEventListener('click', function() {
        const modal = new bootstrap.Modal(document.getElementById('restoreBackupModal'));
        modal.show();
    });

    // Delete backup button
    document.getElementById('deleteBackupBtn').addEventListener('click', function() {
        const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        modal.show();
    });

    // Restore backup form submission
    document.getElementById('restoreBackupForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {
            components: formData.getAll('components[]'),
            options: formData.getAll('options[]')
        };
        
        restoreBackup(backupId, data);
    });

    // Confirm delete button
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        deleteBackup(backupId);
    });
}

// Verify backup
function verifyBackup(backupId) {
    fetch(`/api/admin/backups/${backupId}/verify`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Backup verification started', 'success');
            loadBackupDetails(backupId);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error verifying backup:', error);
        showNotification('Error verifying backup', 'error');
    });
}

// Restore backup
function restoreBackup(backupId, data) {
    fetch(`/api/admin/backups/${backupId}/restore`, {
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
            bootstrap.Modal.getInstance(document.getElementById('restoreBackupModal')).hide();
            showNotification('Backup restoration started', 'success');
            loadBackupDetails(backupId);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error restoring backup:', error);
        showNotification('Error restoring backup', 'error');
    });
}

// Delete backup
function deleteBackup(backupId) {
    fetch(`/api/admin/backups/${backupId}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal')).hide();
            showNotification('Backup deleted successfully', 'success');
            window.location.href = '/admin/backups';
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting backup:', error);
        showNotification('Error deleting backup', 'error');
    });
}

// Set up real-time updates
function setupRealTimeUpdates(backupId) {
    const ws = new WebSocket('ws://' + window.location.host + '/ws/backup');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        if (data.backup_id === backupId) {
            switch (data.type) {
                case 'backup_verified':
                case 'backup_restored':
                    loadBackupDetails(backupId);
                    showNotification(data.message, 'success');
                    break;
                    
                case 'backup_failed':
                    showNotification(data.message, 'error');
                    break;
            }
        }
    };
    
    ws.onclose = function() {
        // Attempt to reconnect after 5 seconds
        setTimeout(() => setupRealTimeUpdates(backupId), 5000);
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

function formatComponentType(type) {
    const types = {
        'database': 'Database',
        'files': 'Files',
        'config': 'Configuration',
        'logs': 'Logs'
    };
    
    return types[type] || type;
}

function formatDate(date) {
    return new Date(date).toLocaleString();
}

function formatDuration(seconds) {
    if (!seconds) return 'N/A';
    
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remainingSeconds = seconds % 60;
    
    const parts = [];
    if (hours > 0) parts.push(`${hours}h`);
    if (minutes > 0) parts.push(`${minutes}m`);
    if (remainingSeconds > 0 || parts.length === 0) parts.push(`${remainingSeconds}s`);
    
    return parts.join(' ');
}

function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function getComponentIcon(type) {
    const icons = {
        'database': 'fa-database',
        'files': 'fa-folder',
        'config': 'fa-cog',
        'logs': 'fa-file-alt'
    };
    
    return icons[type] || 'fa-file';
}

function getVerificationIcon(status) {
    const icons = {
        'verified': 'fa-check-circle',
        'failed': 'fa-times-circle',
        'pending': 'fa-clock'
    };
    
    return icons[status] || 'fa-question-circle';
}

function formatDetailKey(key) {
    return key.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
}

function formatDetailValue(value) {
    if (typeof value === 'boolean') {
        return value ? 'Yes' : 'No';
    }
    return value;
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