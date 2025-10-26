class BackupManagement {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            status: '',
            type: '',
            date: ''
        };
        this.initializeEventListeners();
        this.loadBackupHistory();
        this.loadBackupOverview();
    }

    initializeEventListeners() {
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                this.switchTab(e.target.dataset.tab);
            });
        });

        // Create backup button
        document.getElementById('createBackupBtn').addEventListener('click', () => {
            this.showCreateBackupModal();
        });

        // Schedule backup button
        document.getElementById('scheduleBackupBtn').addEventListener('click', () => {
            this.showScheduleBackupModal();
        });

        // Search and filters
        document.querySelector('.search-box input').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadBackupHistory();
        });

        document.getElementById('statusFilter').addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadBackupHistory();
        });

        document.getElementById('typeFilter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadBackupHistory();
        });

        document.getElementById('dateFilter').addEventListener('change', (e) => {
            this.filters.date = e.target.value;
            this.currentPage = 1;
            this.loadBackupHistory();
        });

        document.getElementById('resetFilters').addEventListener('click', () => {
            this.resetFilters();
        });

        // Pagination
        document.getElementById('prevPage').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadBackupHistory();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.loadBackupHistory();
            }
        });

        // Form submissions
        document.getElementById('createBackupForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.createBackup();
        });

        document.getElementById('scheduleBackupForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.scheduleBackup();
        });

        document.getElementById('restoreForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.restoreBackup();
        });

        // Close modals
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideAllModals();
            });
        });
    }

    switchTab(tabId) {
        // Update active tab
        document.querySelectorAll('.tab-btn').forEach(button => {
            button.classList.toggle('active', button.dataset.tab === tabId);
        });

        // Show selected tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.toggle('active', content.id === tabId);
        });

        // Load tab-specific data
        switch (tabId) {
            case 'history':
                this.loadBackupHistory();
                break;
            case 'schedules':
                this.loadScheduledBackups();
                break;
            case 'restore':
                this.loadRestorePoints();
                break;
            case 'storage':
                this.loadStorageManagement();
                break;
        }
    }

    async loadBackupOverview() {
        try {
            const response = await fetch('/api/admin/backups/overview');
            const data = await response.json();

            if (data.success) {
                document.getElementById('totalBackups').textContent = data.data.totalBackups;
                document.getElementById('storageUsed').textContent = this.formatBytes(data.data.storageUsed);
                document.getElementById('lastBackup').textContent = data.data.lastBackup || 'Never';
                document.getElementById('lastBackupStatus').textContent = data.data.lastBackupStatus || '-';
                document.getElementById('nextBackup').textContent = data.data.nextBackup || '-';
                document.getElementById('scheduleStatus').textContent = data.data.scheduleStatus || 'Not scheduled';
            }
        } catch (error) {
            console.error('Error loading backup overview:', error);
            this.showError('Failed to load backup overview');
        }
    }

    async loadBackupHistory() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.itemsPerPage,
                ...this.filters
            });

            const response = await fetch(`/api/admin/backups/history?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.renderBackupHistory(data.data);
                this.updatePagination(data.meta);
            }
        } catch (error) {
            console.error('Error loading backup history:', error);
            this.showError('Failed to load backup history');
        }
    }

    renderBackupHistory(backups) {
        const tbody = document.getElementById('backupHistoryBody');
        tbody.innerHTML = '';

        backups.forEach(backup => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${backup.name}</td>
                <td>${this.formatBackupType(backup.type)}</td>
                <td>${this.formatBytes(backup.size)}</td>
                <td>${this.formatDate(backup.created_at)}</td>
                <td>
                    <span class="status-badge ${backup.status.toLowerCase()}">
                        ${backup.status}
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="action-btn download" data-id="${backup.id}" title="Download">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="action-btn restore" data-id="${backup.id}" title="Restore">
                            <i class="fas fa-undo"></i>
                        </button>
                        <button class="action-btn delete" data-id="${backup.id}" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(row);
        });

        // Add event listeners to action buttons
        this.initializeActionButtons();
    }

    initializeActionButtons() {
        document.querySelectorAll('.action-btn.download').forEach(button => {
            button.addEventListener('click', (e) => {
                this.downloadBackup(e.target.closest('button').dataset.id);
            });
        });

        document.querySelectorAll('.action-btn.restore').forEach(button => {
            button.addEventListener('click', (e) => {
                this.showRestoreModal(e.target.closest('button').dataset.id);
            });
        });

        document.querySelectorAll('.action-btn.delete').forEach(button => {
            button.addEventListener('click', (e) => {
                this.deleteBackup(e.target.closest('button').dataset.id);
            });
        });
    }

    updatePagination(meta) {
        this.totalPages = meta.last_page;
        document.getElementById('pageInfo').textContent = `Page ${meta.current_page} of ${meta.last_page}`;
        document.getElementById('prevPage').disabled = meta.current_page === 1;
        document.getElementById('nextPage').disabled = meta.current_page === meta.last_page;
    }

    async createBackup() {
        try {
            const form = document.getElementById('createBackupForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('/api/admin/backups', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.showSuccess('Backup created successfully');
                this.loadBackupHistory();
                this.loadBackupOverview();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Error creating backup:', error);
            this.showError('Failed to create backup');
        }
    }

    async scheduleBackup() {
        try {
            const form = document.getElementById('scheduleBackupForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('/api/admin/backups/schedule', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.showSuccess('Backup scheduled successfully');
                this.loadScheduledBackups();
                this.loadBackupOverview();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Error scheduling backup:', error);
            this.showError('Failed to schedule backup');
        }
    }

    async restoreBackup() {
        try {
            const form = document.getElementById('restoreForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('/api/admin/backups/restore', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.showSuccess('Backup restored successfully');
                this.loadBackupHistory();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Error restoring backup:', error);
            this.showError('Failed to restore backup');
        }
    }

    async downloadBackup(backupId) {
        try {
            const response = await fetch(`/api/admin/backups/${backupId}/download`);
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `backup-${backupId}.zip`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
            } else {
                throw new Error('Download failed');
            }
        } catch (error) {
            console.error('Error downloading backup:', error);
            this.showError('Failed to download backup');
        }
    }

    async deleteBackup(backupId) {
        if (!confirm('Are you sure you want to delete this backup?')) {
            return;
        }

        try {
            const response = await fetch(`/api/admin/backups/${backupId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.showSuccess('Backup deleted successfully');
                this.loadBackupHistory();
                this.loadBackupOverview();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Error deleting backup:', error);
            this.showError('Failed to delete backup');
        }
    }

    showCreateBackupModal() {
        document.getElementById('createBackupModal').style.display = 'block';
    }

    showScheduleBackupModal() {
        document.getElementById('scheduleBackupModal').style.display = 'block';
    }

    showRestoreModal(backupId) {
        document.getElementById('restoreModal').style.display = 'block';
        document.getElementById('restorePoint').value = backupId;
    }

    hideAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }

    resetFilters() {
        this.filters = {
            search: '',
            status: '',
            type: '',
            date: ''
        };

        document.querySelector('.search-box input').value = '';
        document.getElementById('statusFilter').value = '';
        document.getElementById('typeFilter').value = '';
        document.getElementById('dateFilter').value = '';

        this.currentPage = 1;
        this.loadBackupHistory();
    }

    formatBackupType(type) {
        return type.charAt(0).toUpperCase() + type.slice(1);
    }

    formatBytes(bytes) {
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        let value = bytes;
        let unitIndex = 0;

        while (value >= 1024 && unitIndex < units.length - 1) {
            value /= 1024;
            unitIndex++;
        }

        return `${value.toFixed(2)} ${units[unitIndex]}`;
    }

    formatDate(dateString) {
        return new Date(dateString).toLocaleString();
    }

    showSuccess(message) {
        // Implement success notification
        console.log('Success:', message);
    }

    showError(message) {
        // Implement error notification
        console.error('Error:', message);
    }
}

// Initialize backup management when the page loads
document.addEventListener('DOMContentLoaded', () => {
    new BackupManagement();
}); 