class ReportsManagement {
    constructor() {
        this.charts = {};
        this.dateRange = {
            start: new Date(),
            end: new Date()
        };
        this.initializeEventListeners();
        this.initializeCharts();
        this.loadData();
    }

    initializeEventListeners() {
        // Date range filter
        document.getElementById('startDate').addEventListener('change', (e) => {
            this.dateRange.start = new Date(e.target.value);
        });

        document.getElementById('endDate').addEventListener('change', (e) => {
            this.dateRange.end = new Date(e.target.value);
        });

        // Preset buttons
        document.querySelectorAll('.preset-buttons button').forEach(button => {
            button.addEventListener('click', () => {
                this.setDatePreset(button.dataset.preset);
            });
        });

        // Apply filter
        document.getElementById('applyDateFilter').addEventListener('click', () => {
            this.loadData();
        });

        // Refresh data
        document.getElementById('refreshDataBtn').addEventListener('click', () => {
            this.loadData();
        });

        // Export report
        document.getElementById('exportReportBtn').addEventListener('click', () => {
            this.showExportModal();
        });

        // Export modal
        document.getElementById('exportForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.exportReport();
        });

        document.getElementById('cancelExportBtn').addEventListener('click', () => {
            this.hideExportModal();
        });

        // Chart interval changes
        document.getElementById('revenueInterval').addEventListener('change', () => {
            this.updateRevenueChart();
        });

        document.getElementById('distributionType').addEventListener('change', () => {
            this.updateDistributionChart();
        });

        document.getElementById('activityMetric').addEventListener('change', () => {
            this.updateActivityChart();
        });

        document.getElementById('performanceMetric').addEventListener('change', () => {
            this.updatePerformanceChart();
        });
    }

    initializeCharts() {
        // Revenue Chart
        this.charts.revenue = new Chart(
            document.getElementById('revenueChart'),
            {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Revenue',
                        data: [],
                        borderColor: '#2563eb',
                        tension: 0.4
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
                                callback: value => `$${value}`
                            }
                        }
                    }
                }
            }
        );

        // Distribution Chart
        this.charts.distribution = new Chart(
            document.getElementById('distributionChart'),
            {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [
                            '#2563eb',
                            '#059669',
                            '#dc2626',
                            '#d97706'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            }
        );

        // Activity Chart
        this.charts.activity = new Chart(
            document.getElementById('activityChart'),
            {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Activity',
                        data: [],
                        backgroundColor: '#2563eb'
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
            }
        );

        // Performance Chart
        this.charts.performance = new Chart(
            document.getElementById('performanceChart'),
            {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Performance',
                        data: [],
                        backgroundColor: '#2563eb'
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
            }
        );
    }

    async loadData() {
        try {
            const response = await fetch('/api/admin/reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    start_date: this.dateRange.start.toISOString(),
                    end_date: this.dateRange.end.toISOString()
                })
            });

            if (!response.ok) {
                throw new Error('Failed to load report data');
            }

            const data = await response.json();
            this.updateDashboard(data);
        } catch (error) {
            console.error('Error loading report data:', error);
            this.showError('Failed to load report data. Please try again.');
        }
    }

    updateDashboard(data) {
        // Update stats
        this.updateStats(data.stats);

        // Update charts
        this.updateRevenueChart(data.revenue);
        this.updateDistributionChart(data.distribution);
        this.updateActivityChart(data.activity);
        this.updatePerformanceChart(data.performance);

        // Update tables
        this.updateTopBusinesses(data.top_businesses);
        this.updateRecentActivity(data.recent_activity);
    }

    updateStats(stats) {
        document.getElementById('totalRevenue').textContent = this.formatCurrency(stats.total_revenue);
        document.getElementById('activeUsers').textContent = stats.active_users;
        document.getElementById('activeBusinesses').textContent = stats.active_businesses;
        document.getElementById('totalTransactions').textContent = stats.total_transactions;

        // Update changes
        this.updateStatChange('revenueChange', stats.revenue_change);
        this.updateStatChange('usersChange', stats.users_change);
        this.updateStatChange('businessesChange', stats.businesses_change);
        this.updateStatChange('transactionsChange', stats.transactions_change);
    }

    updateStatChange(elementId, change) {
        const element = document.getElementById(elementId);
        const isPositive = change >= 0;
        element.textContent = `${isPositive ? '+' : ''}${change}%`;
        element.className = `stat-change ${isPositive ? 'positive' : 'negative'}`;
    }

    updateRevenueChart(data) {
        const chart = this.charts.revenue;
        chart.data.labels = data.labels;
        chart.data.datasets[0].data = data.values;
        chart.update();
    }

    updateDistributionChart(data) {
        const chart = this.charts.distribution;
        chart.data.labels = data.labels;
        chart.data.datasets[0].data = data.values;
        chart.update();
    }

    updateActivityChart(data) {
        const chart = this.charts.activity;
        chart.data.labels = data.labels;
        chart.data.datasets[0].data = data.values;
        chart.update();
    }

    updatePerformanceChart(data) {
        const chart = this.charts.performance;
        chart.data.labels = data.labels;
        chart.data.datasets[0].data = data.values;
        chart.update();
    }

    updateTopBusinesses(businesses) {
        const tbody = document.getElementById('topBusinessesTable');
        tbody.innerHTML = '';

        businesses.forEach(business => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${business.name}</td>
                <td>${this.formatCurrency(business.revenue)}</td>
                <td>${business.transactions}</td>
                <td>
                    <span class="stat-change ${business.growth >= 0 ? 'positive' : 'negative'}">
                        ${business.growth >= 0 ? '+' : ''}${business.growth}%
                    </span>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updateRecentActivity(activities) {
        const container = document.getElementById('recentActivityList');
        container.innerHTML = '';

        activities.forEach(activity => {
            const div = document.createElement('div');
            div.className = 'activity-item';
            div.innerHTML = `
                <div class="activity-icon">
                    <i class="fas ${this.getActivityIcon(activity.type)}"></i>
                </div>
                <div class="activity-info">
                    <div class="activity-title">${activity.title}</div>
                    <div class="activity-meta">
                        ${activity.description} • ${this.formatDate(activity.created_at)}
                    </div>
                </div>
            `;
            container.appendChild(div);
        });
    }

    setDatePreset(preset) {
        const today = new Date();
        let start = new Date();

        switch (preset) {
            case 'today':
                start.setHours(0, 0, 0, 0);
                break;
            case 'week':
                start.setDate(today.getDate() - 7);
                break;
            case 'month':
                start.setMonth(today.getMonth() - 1);
                break;
            case 'year':
                start.setFullYear(today.getFullYear() - 1);
                break;
        }

        this.dateRange.start = start;
        this.dateRange.end = today;

        document.getElementById('startDate').value = this.formatDateForInput(start);
        document.getElementById('endDate').value = this.formatDateForInput(today);
    }

    showExportModal() {
        document.getElementById('exportModal').style.display = 'block';
    }

    hideExportModal() {
        document.getElementById('exportModal').style.display = 'none';
    }

    async exportReport() {
        const format = document.getElementById('exportFormat').value;
        const type = document.getElementById('exportType').value;

        try {
            const response = await fetch('/api/admin/reports/export', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    format,
                    type,
                    start_date: this.dateRange.start.toISOString(),
                    end_date: this.dateRange.end.toISOString()
                })
            });

            if (!response.ok) {
                throw new Error('Failed to export report');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `report-${type}-${this.formatDateForFilename(new Date())}.${format}`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);

            this.hideExportModal();
            this.showSuccess('Report exported successfully');
        } catch (error) {
            console.error('Error exporting report:', error);
            this.showError('Failed to export report. Please try again.');
        }
    }

    getActivityIcon(type) {
        const icons = {
            transaction: 'fa-exchange-alt',
            user: 'fa-user',
            business: 'fa-building',
            system: 'fa-cog'
        };
        return icons[type] || 'fa-info-circle';
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(amount);
    }

    formatDate(date) {
        return new Intl.DateTimeFormat('en-US', {
            dateStyle: 'medium',
            timeStyle: 'short'
        }).format(new Date(date));
    }

    formatDateForInput(date) {
        return date.toISOString().split('T')[0];
    }

    formatDateForFilename(date) {
        return date.toISOString().split('T')[0];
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

// Initialize reports management
const reportsManagement = new ReportsManagement(); 