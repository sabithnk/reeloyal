document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    if (!localStorage.getItem('auth_token')) {
        window.location.href = 'login.html';
        return;
    }

    // Initialize charts
    initializeCharts();
    
    // Load dashboard data
    loadDashboardData();
    
    // Set up real-time updates
    setupRealTimeUpdates();
});

// Initialize charts
function initializeCharts() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Revenue',
                data: [30000, 45000, 35000, 50000, 49000, 60000],
                borderColor: '#4a90e2',
                backgroundColor: 'rgba(74, 144, 226, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: value => '$' + value.toLocaleString()
                    }
                }
            }
        }
    });

    // User Growth Chart
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
    new Chart(userGrowthCtx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'New Users',
                data: [150, 230, 180, 290, 200, 250],
                backgroundColor: '#4a90e2'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Load dashboard data
async function loadDashboardData() {
    try {
        const response = await fetch('/api/admin/dashboard', {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('Failed to load dashboard data');
        }

        const data = await response.json();
        updateDashboardStats(data.stats);
        updateRecentActivity(data.recentActivity);
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        showError('Failed to load dashboard data. Please try again later.');
    }
}

// Update dashboard statistics
function updateDashboardStats(stats) {
    // Update total users
    document.querySelector('.stat-card:nth-child(1) .stat-value').textContent = stats.totalUsers.toLocaleString();
    document.querySelector('.stat-card:nth-child(1) .stat-change').textContent = 
        `${stats.userGrowth > 0 ? '+' : ''}${stats.userGrowth}% from last month`;

    // Update active businesses
    document.querySelector('.stat-card:nth-child(2) .stat-value').textContent = stats.activeBusinesses.toLocaleString();
    document.querySelector('.stat-card:nth-child(2) .stat-change').textContent = 
        `${stats.businessGrowth > 0 ? '+' : ''}${stats.businessGrowth}% from last month`;

    // Update transactions
    document.querySelector('.stat-card:nth-child(3) .stat-value').textContent = 
        '$' + stats.totalTransactions.toLocaleString();
    document.querySelector('.stat-card:nth-child(3) .stat-change').textContent = 
        `${stats.transactionGrowth > 0 ? '+' : ''}${stats.transactionGrowth}% from last month`;

    // Update active chapters
    document.querySelector('.stat-card:nth-child(4) .stat-value').textContent = stats.activeChapters.toLocaleString();
    document.querySelector('.stat-card:nth-child(4) .stat-change').textContent = 
        `${stats.chapterGrowth > 0 ? '+' : ''}${stats.chapterGrowth}% from last month`;
}

// Update recent activity
function updateRecentActivity(activities) {
    const activityList = document.querySelector('.activity-list');
    activityList.innerHTML = '';

    activities.forEach(activity => {
        const activityItem = document.createElement('div');
        activityItem.className = 'activity-item';
        activityItem.innerHTML = `
            <div class="activity-icon">
                <i class="fas ${getActivityIcon(activity.type)}"></i>
            </div>
            <div class="activity-details">
                <p class="activity-text">${activity.description}</p>
                <p class="activity-time">${formatTimeAgo(activity.timestamp)}</p>
            </div>
        `;
        activityList.appendChild(activityItem);
    });
}

// Get activity icon based on type
function getActivityIcon(type) {
    const icons = {
        'user': 'fa-user-plus',
        'business': 'fa-store',
        'transaction': 'fa-exchange-alt',
        'chapter': 'fa-layer-group'
    };
    return icons[type] || 'fa-info-circle';
}

// Format timestamp to "time ago"
function formatTimeAgo(timestamp) {
    const seconds = Math.floor((new Date() - new Date(timestamp)) / 1000);
    
    let interval = Math.floor(seconds / 31536000);
    if (interval > 1) return interval + ' years ago';
    
    interval = Math.floor(seconds / 2592000);
    if (interval > 1) return interval + ' months ago';
    
    interval = Math.floor(seconds / 86400);
    if (interval > 1) return interval + ' days ago';
    
    interval = Math.floor(seconds / 3600);
    if (interval > 1) return interval + ' hours ago';
    
    interval = Math.floor(seconds / 60);
    if (interval > 1) return interval + ' minutes ago';
    
    return Math.floor(seconds) + ' seconds ago';
}

// Set up real-time updates
function setupRealTimeUpdates() {
    // Update dashboard data every 5 minutes
    setInterval(loadDashboardData, 5 * 60 * 1000);
}

// Show error message
function showError(message) {
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.textContent = message;
    document.querySelector('.dashboard-content').prepend(errorDiv);
    
    setTimeout(() => {
        errorDiv.remove();
    }, 5000);
} 