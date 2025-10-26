// Dashboard functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts
    initializeCharts();
    
    // Load initial data
    loadDashboardData();
    
    // Set up event listeners
    setupEventListeners();
    
    // Set up real-time updates
    setupRealTimeUpdates();
});

// Initialize charts
function initializeCharts() {
    // Performance metrics chart
    const ctx = document.getElementById('performanceChart').getContext('2d');
    window.performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Backup Duration',
                    data: [],
                    borderColor: '#3498db',
                    tension: 0.4
                },
                {
                    label: 'Restore Duration',
                    data: [],
                    borderColor: '#2ecc71',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Duration (seconds)'
                    }
                }
            }
        }
    });
}

// Load dashboard data
function loadDashboardData() {
    // Load overview statistics
    fetch('/api/admin/backups/statistics')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateOverviewCards(data.data);
            }
        })
        .catch(error => console.error('Error loading statistics:', error));

    // Load recent activity
    fetch('/api/admin/backups/activity')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateActivityList(data.data);
            }
        })
        .catch(error => console.error('Error loading activity:', error));

    // Load system status
    fetch('/api/admin/backups/status')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateSystemStatus(data.data);
            }
        })
        .catch(error => console.error('Error loading status:', error));

    // Load performance metrics
    fetch('/api/admin/backups/performance')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updatePerformanceChart(data.data);
            }
        })
        .catch(error => console.error('Error loading performance:', error));
}

// Update overview cards
function updateOverviewCards(data) {
    // Update total backups
    document.getElementById('totalBackups').textContent = data.total_backups;
    document.getElementById('backupTrend').textContent = `${data.backup_trend}% from last period`;
    document.getElementById('backupTrend').className = `card-trend ${data.backup_trend >= 0 ? 'positive' : 'negative'}`;

    // Update storage usage
    document.getElementById('storageUsage').textContent = formatBytes(data.storage_usage);
    document.getElementById('storageTrend').textContent = `${data.storage_trend}% from last period`;
    document.getElementById('storageTrend').className = `card-trend ${data.storage_trend >= 0 ? 'positive' : 'negative'}`;

    // Update success rate
    document.getElementById('successRate').textContent = `${data.success_rate}%`;
    document.getElementById('successTrend').textContent = `${data.success_trend}% from last period`;
    document.getElementById('successTrend').className = `card-trend ${data.success_trend >= 0 ? 'positive' : 'negative'}`;

    // Update verification rate
    document.getElementById('verificationRate').textContent = `${data.verification_rate}%`;
    document.getElementById('verificationTrend').textContent = `${data.verification_trend}% from last period`;
    document.getElementById('verificationTrend').className = `card-trend ${data.verification_trend >= 0 ? 'positive' : 'negative'}`;
}

// Update activity list
function updateActivityList(activities) {
    const activityList = document.getElementById('activityList');
    activityList.innerHTML = '';

    activities.forEach(activity => {
        const item = document.createElement('div');
        item.className = 'activity-item';
        
        const iconClass = getActivityIconClass(activity.type);
        const statusClass = getActivityStatusClass(activity.status);
        
        item.innerHTML = `
            <div class="activity-icon ${statusClass}">
                <i class="fas ${iconClass}"></i>
            </div>
            <div class="activity-details">
                <div class="activity-title">${activity.title}</div>
                <div class="activity-time">${formatTime(activity.created_at)}</div>
            </div>
        `;
        
        activityList.appendChild(item);
    });
}

// Update system status
function updateSystemStatus(status) {
    // Update storage status
    document.getElementById('storageStatus').textContent = status.storage.status;
    document.getElementById('storageStatus').className = `status-value ${getStatusClass(status.storage.status)}`;

    // Update database status
    document.getElementById('databaseStatus').textContent = status.database.status;
    document.getElementById('databaseStatus').className = `status-value ${getStatusClass(status.database.status)}`;

    // Update backup service status
    document.getElementById('backupServiceStatus').textContent = status.backup_service.status;
    document.getElementById('backupServiceStatus').className = `status-value ${getStatusClass(status.backup_service.status)}`;

    // Update verification service status
    document.getElementById('verificationServiceStatus').textContent = status.verification_service.status;
    document.getElementById('verificationServiceStatus').className = `status-value ${getStatusClass(status.verification_service.status)}`;
}

// Update performance chart
function updatePerformanceChart(data) {
    const chart = window.performanceChart;
    
    chart.data.labels = data.labels;
    chart.data.datasets[0].data = data.backup_duration;
    chart.data.datasets[1].data = data.restore_duration;
    
    chart.update();
}

// Set up event listeners
function setupEventListeners() {
    // Create backup button
    document.getElementById('createBackupBtn').addEventListener('click', () => {
        const modal = new bootstrap.Modal(document.getElementById('createBackupModal'));
        modal.show();
    });

    // Create backup form submission
    document.getElementById('createBackupForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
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
                loadDashboardData();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error creating backup:', error);
            showNotification('Error creating backup', 'error');
        });
    });

    // Verify all backups button
    document.getElementById('verifyAllBtn').addEventListener('click', () => {
        fetch('/api/admin/backups/verify-all', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('All backups verified successfully', 'success');
                loadDashboardData();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error verifying backups:', error);
            showNotification('Error verifying backups', 'error');
        });
    });
}

// Set up real-time updates
function setupRealTimeUpdates() {
    // Set up WebSocket connection
    const ws = new WebSocket('ws://' + window.location.host + '/ws/backup');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        switch (data.type) {
            case 'backup_created':
            case 'backup_verified':
            case 'backup_restored':
                loadDashboardData();
                showNotification(data.message, 'success');
                break;
                
            case 'backup_failed':
                showNotification(data.message, 'error');
                break;
                
            case 'status_update':
                updateSystemStatus(data.status);
                break;
        }
    };
    
    ws.onclose = function() {
        // Attempt to reconnect after 5 seconds
        setTimeout(setupRealTimeUpdates, 5000);
    };
}

// Helper functions
function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleString();
}

function getActivityIconClass(type) {
    const icons = {
        'backup': 'fa-database',
        'restore': 'fa-undo',
        'verify': 'fa-check-circle',
        'schedule': 'fa-clock'
    };
    
    return icons[type] || 'fa-info-circle';
}

function getActivityStatusClass(status) {
    const classes = {
        'success': 'success',
        'warning': 'warning',
        'error': 'error'
    };
    
    return classes[status] || 'info';
}

function getStatusClass(status) {
    const classes = {
        'operational': 'text-success',
        'degraded': 'text-warning',
        'down': 'text-danger'
    };
    
    return classes[status] || 'text-secondary';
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