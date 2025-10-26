class LogsManagement {
    constructor() {
        this.currentType = 'activity';
        this.currentPage = 1;
        this.filters = {
            search: '',
            level: '',
            source: '',
            startDate: '',
            endDate: ''
        };
        this.initializeEventListeners();
        this.loadLogs();
    }

    initializeEventListeners() {
        // Log type navigation
        document.querySelectorAll('.log-type').forEach(button => {
            button.addEventListener('click', () => {
                this.switchLogType(button.dataset.type);
            });
        });

        // Search input
        document.getElementById('logSearch').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
        });

        // Filter selects
        document.getElementById('logLevel').addEventListener('change', (e) => {
            this.filters.level = e.target.value;
        });

        document.getElementById('logSource').addEventListener('change', (e) => {
            this.filters.source = e.target.value;
        });

        // Date inputs
        document.getElementById('startDate').addEventListener('change', (e) => {
            this.filters.startDate = e.target.value;
        });

        document.getElementById('endDate').addEventListener('change', (e) => {
            this.filters.endDate = e.target.value;
        });

        // Apply filters
        document.getElementById('applyFiltersBtn').addEventListener('click', () => {
            this.currentPage = 1;
            this.loadLogs();
        });

        // Pagination
        document.getElementById('prevPageBtn').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadLogs();
            }
        });

        document.getElementById('nextPageBtn').addEventListener('click', () => {
            this.currentPage++;
            this.loadLogs();
        });

        // Export logs
        document.getElementById('exportLogsBtn').addEventListener('click', () => {
            this.showExportModal();
        });

        document.getElementById('exportForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.exportLogs();
        });

        document.getElementById('cancelExportBtn').addEventListener('click', () => {
            this.hideExportModal();
        });

        // Clear logs
        document.getElementById('clearLogsBtn').addEventListener('click', () => {
            this.showClearLogsModal();
        });

        document.getElementById('confirmClearBtn').addEventListener('click', () => {
            this.clearLogs();
        });

        document.getElementById('cancelClearBtn').addEventListener('click', () => {
            this.hideClearLogsModal();
        });

        // Refresh logs
        document.getElementById('refreshLogsBtn').addEventListener('click', () => {
            this.loadLogs();
        });

        // Close modals
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideAllModals();
            });
        });
    }

    async loadLogs() {
        try {
            const response = await fetch(`/api/admin/logs/${this.currentType}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    page: this.currentPage,
                    ...this.filters
                })
            });

            if (!response.ok) {
                throw new Error('Failed to load logs');
            }

            const data = await response.json();
            this.renderLogs(data.logs);
            this.updatePagination(data.pagination);
        } catch (error) {
            console.error('Error loading logs:', error);
            this.showError('Failed to load logs. Please try again.');
        }
    }

    renderLogs(logs) {
        const tbody = document.getElementById('logsTableBody');
        tbody.innerHTML = '';

        logs.forEach(log => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${this.formatDate(log.timestamp)}</td>
                <td>
                    <span class="log-level ${log.level.toLowerCase()}">${log.level}</span>
                </td>
                <td>${log.source}</td>
                <td>${this.truncateMessage(log.message)}</td>
                <td>${log.user || '-'}</td>
                <td>${log.ip_address}</td>
                <td>
                    <button class="btn-secondary" onclick="logsManagement.showLogDetails(${log.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updatePagination(pagination) {
        const prevBtn = document.getElementById('prevPageBtn');
        const nextBtn = document.getElementById('nextPageBtn');
        const pageInfo = document.getElementById('pageInfo');

        prevBtn.disabled = pagination.current_page === 1;
        nextBtn.disabled = pagination.current_page === pagination.last_page;
        pageInfo.textContent = `Page ${pagination.current_page} of ${pagination.last_page}`;
    }

    switchLogType(type) {
        this.currentType = type;
        this.currentPage = 1;
        this.filters = {
            search: '',
            level: '',
            source: '',
            startDate: '',
            endDate: ''
        };

        // Update UI
        document.querySelectorAll('.log-type').forEach(button => {
            button.classList.toggle('active', button.dataset.type === type);
        });

        // Reset filters
        document.getElementById('logSearch').value = '';
        document.getElementById('logLevel').value = '';
        document.getElementById('logSource').value = '';
        document.getElementById('startDate').value = '';
        document.getElementById('endDate').value = '';

        this.loadLogs();
    }

    async showLogDetails(logId) {
        try {
            const response = await fetch(`/api/admin/logs/${logId}`);
            if (!response.ok) {
                throw new Error('Failed to load log details');
            }

            const log = await response.json();
            this.populateLogDetails(log);
            this.showLogDetailsModal();
        } catch (error) {
            console.error('Error loading log details:', error);
            this.showError('Failed to load log details. Please try again.');
        }
    }

    populateLogDetails(log) {
        document.getElementById('detailTimestamp').textContent = this.formatDate(log.timestamp);
        document.getElementById('detailLevel').textContent = log.level;
        document.getElementById('detailSource').textContent = log.source;
        document.getElementById('detailMessage').textContent = log.message;
        document.getElementById('detailUser').textContent = log.user || '-';
        document.getElementById('detailIp').textContent = log.ip_address;
        document.getElementById('detailUserAgent').textContent = log.user_agent;
        document.getElementById('detailContext').textContent = JSON.stringify(log.context, null, 2);
    }

    async exportLogs() {
        try {
            const formData = new FormData(document.getElementById('exportForm'));
            const format = formData.get('format');
            const fields = Array.from(formData.getAll('fields'));

            const response = await fetch('/api/admin/logs/export', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    type: this.currentType,
                    format,
                    fields,
                    ...this.filters
                })
            });

            if (!response.ok) {
                throw new Error('Failed to export logs');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `logs-${this.currentType}-${this.formatDateForFilename(new Date())}.${format}`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);

            this.hideExportModal();
            this.showSuccess('Logs exported successfully');
        } catch (error) {
            console.error('Error exporting logs:', error);
            this.showError('Failed to export logs. Please try again.');
        }
    }

    async clearLogs() {
        try {
            const logType = document.getElementById('clearLogsType').value;
            const response = await fetch('/api/admin/logs/clear', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ type: logType })
            });

            if (!response.ok) {
                throw new Error('Failed to clear logs');
            }

            this.hideClearLogsModal();
            this.loadLogs();
            this.showSuccess('Logs cleared successfully');
        } catch (error) {
            console.error('Error clearing logs:', error);
            this.showError('Failed to clear logs. Please try again.');
        }
    }

    // Modal Management
    showLogDetailsModal() {
        document.getElementById('logDetailsModal').style.display = 'block';
    }

    showExportModal() {
        document.getElementById('exportModal').style.display = 'block';
    }

    showClearLogsModal() {
        document.getElementById('clearLogsModal').style.display = 'block';
    }

    hideLogDetailsModal() {
        document.getElementById('logDetailsModal').style.display = 'none';
    }

    hideExportModal() {
        document.getElementById('exportModal').style.display = 'none';
    }

    hideClearLogsModal() {
        document.getElementById('clearLogsModal').style.display = 'none';
    }

    hideAllModals() {
        this.hideLogDetailsModal();
        this.hideExportModal();
        this.hideClearLogsModal();
    }

    // Utility Functions
    formatDate(date) {
        return new Intl.DateTimeFormat('en-US', {
            dateStyle: 'medium',
            timeStyle: 'medium'
        }).format(new Date(date));
    }

    formatDateForFilename(date) {
        return date.toISOString().split('T')[0];
    }

    truncateMessage(message, length = 100) {
        return message.length > length ? message.substring(0, length) + '...' : message;
    }

    showError(message) {
        // Implement error notification
        console.error(message);
    }

    showSuccess(message) {
        // Implement success notification
        console.log(message);
    }
}

// Initialize logs management
const logsManagement = new LogsManagement(); 