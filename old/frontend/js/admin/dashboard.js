// Dashboard initialization
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    loadRecentActivity();
    initializeEventListeners();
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
                data: [12000, 19000, 15000, 25000, 22000, 30000],
                borderColor: '#0984e3',
                backgroundColor: 'rgba(9, 132, 227, 0.1)',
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
                    grid: {
                        display: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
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
                backgroundColor: '#00b894',
                borderRadius: 4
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
                    grid: {
                        display: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Load recent activity
function loadRecentActivity() {
    const activityList = document.querySelector('.activity-list');
    
    // Sample activity data (replace with API call)
    const activities = [
        {
            type: 'user',
            message: 'New user registered',
            time: '5 minutes ago',
            user: 'John Doe'
        },
        {
            type: 'transaction',
            message: 'New transaction completed',
            time: '15 minutes ago',
            amount: '$1,234'
        },
        {
            type: 'business',
            message: 'New business registered',
            time: '1 hour ago',
            business: 'Tech Solutions Inc.'
        }
    ];

    // Clear existing activities
    activityList.innerHTML = '';

    // Add activities to the list
    activities.forEach(activity => {
        const activityItem = document.createElement('div');
        activityItem.className = 'activity-item';
        
        let icon = '';
        switch(activity.type) {
            case 'user':
                icon = '<i class="fas fa-user-plus"></i>';
                break;
            case 'transaction':
                icon = '<i class="fas fa-exchange-alt"></i>';
                break;
            case 'business':
                icon = '<i class="fas fa-building"></i>';
                break;
        }

        activityItem.innerHTML = `
            <div class="activity-icon">
                ${icon}
            </div>
            <div class="activity-content">
                <p class="activity-message">${activity.message}</p>
                <p class="activity-details">
                    ${activity.user ? `by ${activity.user}` : ''}
                    ${activity.amount ? `Amount: ${activity.amount}` : ''}
                    ${activity.business ? `Business: ${activity.business}` : ''}
                </p>
                <p class="activity-time">${activity.time}</p>
            </div>
        `;

        activityList.appendChild(activityItem);
    });
}

// Initialize event listeners
function initializeEventListeners() {
    // User menu toggle
    const userMenu = document.querySelector('.user-menu');
    if (userMenu) {
        userMenu.addEventListener('click', function(e) {
            e.stopPropagation();
            this.classList.toggle('active');
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.user-menu')) {
            const userMenu = document.querySelector('.user-menu');
            if (userMenu) {
                userMenu.classList.remove('active');
            }
        }
    });

    // Search functionality
    const searchInput = document.querySelector('.search-bar input');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            // Implement search functionality
            console.log('Searching for:', e.target.value);
        });
    }
}

// API calls
async function fetchDashboardData() {
    try {
        const response = await fetch('/api/admin/dashboard');
        const data = await response.json();
        
        if (data.success) {
            updateDashboardStats(data.data);
        } else {
            console.error('Error fetching dashboard data:', data.message);
        }
    } catch (error) {
        console.error('Error fetching dashboard data:', error);
    }
}

function updateDashboardStats(data) {
    // Update statistics cards
    const stats = {
        users: data.users,
        businesses: data.businesses,
        transactions: data.transactions,
        chapters: data.chapters
    };

    Object.entries(stats).forEach(([key, value]) => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = value;
        }
    });
}

// Refresh dashboard data periodically
setInterval(fetchDashboardData, 300000); // Every 5 minutes

// Export functions for testing
window.dashboard = {
    initializeCharts,
    loadRecentActivity,
    fetchDashboardData
}; 