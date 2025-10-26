// API Base URL
const API_BASE_URL = '/api';

// Authentication
const auth = {
    token: localStorage.getItem('token'),
    
    // Check if user is authenticated
    isAuthenticated() {
        return !!this.token;
    },

    // Set authentication token
    setToken(token) {
        this.token = token;
        localStorage.setItem('token', token);
    },

    // Remove authentication token
    removeToken() {
        this.token = null;
        localStorage.removeItem('token');
    },

    // Get headers with authentication
    getHeaders() {
        return {
            'Authorization': `Bearer ${this.token}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };
    }
};

// Navigation
const navigation = {
    // Initialize navigation
    init() {
        this.bindEvents();
        this.loadSection(window.location.hash || '#dashboard');
    },

    // Bind navigation events
    bindEvents() {
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const section = e.currentTarget.getAttribute('href');
                this.loadSection(section);
            });
        });
    },

    // Load section content
    async loadSection(section) {
        // Update active state in navigation
        document.querySelectorAll('.nav-links li').forEach(li => {
            li.classList.remove('active');
        });
        document.querySelector(`.nav-links a[href="${section}"]`).parentElement.classList.add('active');

        // Hide all sections
        document.querySelectorAll('section').forEach(section => {
            section.classList.remove('active-section');
            section.classList.add('hidden-section');
        });

        // Show selected section
        const targetSection = document.querySelector(section);
        if (targetSection) {
            targetSection.classList.remove('hidden-section');
            targetSection.classList.add('active-section');
        }

        // Load section data
        await this.loadSectionData(section);
    },

    // Load section data
    async loadSectionData(section) {
        switch (section) {
            case '#dashboard':
                await dashboard.loadData();
                break;
            case '#users':
                await users.loadData();
                break;
            case '#businesses':
                await businesses.loadData();
                break;
            case '#chapters':
                await chapters.loadData();
                break;
            case '#transactions':
                await transactions.loadData();
                break;
            case '#reports':
                await reports.loadData();
                break;
            case '#settings':
                await settings.loadData();
                break;
        }
    }
};

// Dashboard Module
const dashboard = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/dashboard`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.updateStats(data.stats);
            this.updateRecentActivity(data.recentActivity);
        } catch (error) {
            console.error('Error loading dashboard data:', error);
            this.showError('Failed to load dashboard data');
        }
    },

    updateStats(stats) {
        // Update statistics cards
        Object.entries(stats).forEach(([key, value]) => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                element.textContent = value;
            }
        });
    },

    updateRecentActivity(activities) {
        const activityList = document.querySelector('.activity-list');
        activityList.innerHTML = activities.map(activity => `
            <div class="activity-item">
                <i class="fas ${this.getActivityIcon(activity.type)}"></i>
                <div class="activity-details">
                    <p>${activity.description}</p>
                    <small>${this.formatDate(activity.created_at)}</small>
                </div>
            </div>
        `).join('');
    },

    getActivityIcon(type) {
        const icons = {
            user: 'fa-user',
            business: 'fa-store',
            chapter: 'fa-book',
            transaction: 'fa-exchange-alt'
        };
        return icons[type] || 'fa-info-circle';
    },

    formatDate(date) {
        return new Date(date).toLocaleString();
    },

    showError(message) {
        // Implement error notification
        console.error(message);
    }
};

// Users Module
const users = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/users`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderUserList(data);
        } catch (error) {
            console.error('Error loading users:', error);
            this.showError('Failed to load users');
        }
    },

    renderUserList(users) {
        // Implement user list rendering
    }
};

// Businesses Module
const businesses = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/businesses`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderBusinessList(data);
        } catch (error) {
            console.error('Error loading businesses:', error);
            this.showError('Failed to load businesses');
        }
    },

    renderBusinessList(businesses) {
        // Implement business list rendering
    }
};

// Chapters Module
const chapters = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/chapters`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderChapterList(data);
        } catch (error) {
            console.error('Error loading chapters:', error);
            this.showError('Failed to load chapters');
        }
    },

    renderChapterList(chapters) {
        // Implement chapter list rendering
    }
};

// Transactions Module
const transactions = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/transactions`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderTransactionList(data);
        } catch (error) {
            console.error('Error loading transactions:', error);
            this.showError('Failed to load transactions');
        }
    },

    renderTransactionList(transactions) {
        // Implement transaction list rendering
    }
};

// Reports Module
const reports = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/reports`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderReports(data);
        } catch (error) {
            console.error('Error loading reports:', error);
            this.showError('Failed to load reports');
        }
    },

    renderReports(reports) {
        // Implement reports rendering
    }
};

// Settings Module
const settings = {
    async loadData() {
        try {
            const response = await fetch(`${API_BASE_URL}/settings`, {
                headers: auth.getHeaders()
            });
            const data = await response.json();
            this.renderSettings(data);
        } catch (error) {
            console.error('Error loading settings:', error);
            this.showError('Failed to load settings');
        }
    },

    renderSettings(settings) {
        // Implement settings rendering
    }
};

// Initialize the application
document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    if (!auth.isAuthenticated()) {
        window.location.href = '/login.html';
        return;
    }

    // Initialize navigation
    navigation.init();

    // Initialize other modules as needed
}); 