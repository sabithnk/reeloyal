class HealthMonitoring {
    constructor() {
        this.charts = {};
        this.refreshInterval = 60000; // 1 minute
        this.initializeCharts();
        this.initializeEventListeners();
        this.startMonitoring();
    }

    initializeCharts() {
        // Initialize CPU Usage Chart
        this.charts.cpu = new Chart(
            document.getElementById('cpuChart'),
            {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'CPU Usage',
                        data: [],
                        borderColor: '#2563eb',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(37, 99, 235, 0.1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: value => value + '%'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            }
        );

        // Initialize Memory Usage Chart
        this.charts.memory = new Chart(
            document.getElementById('memoryChart'),
            {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Memory Usage',
                        data: [],
                        borderColor: '#059669',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(5, 150, 105, 0.1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: value => value + '%'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            }
        );

        // Initialize Disk Usage Chart
        this.charts.disk = new Chart(
            document.getElementById('diskChart'),
            {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Disk Usage',
                        data: [],
                        borderColor: '#d97706',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(217, 119, 6, 0.1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: value => value + '%'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            }
        );

        // Initialize Network Traffic Chart
        this.charts.network = new Chart(
            document.getElementById('networkChart'),
            {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Network Traffic',
                        data: [],
                        borderColor: '#7c3aed',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(124, 58, 237, 0.1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => this.formatBytes(value)
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            }
        );
    }

    initializeEventListeners() {
        // Time interval selectors
        document.querySelectorAll('.metric-actions select').forEach(select => {
            select.addEventListener('change', (e) => {
                const metric = e.target.closest('.metric-card').dataset.metric;
                this.updateMetricTimeRange(metric, e.target.value);
            });
        });

        // Refresh buttons
        document.querySelectorAll('.refresh-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const section = e.target.closest('.detailed-card').dataset.section;
                this.refreshSection(section);
            });
        });

        // Export report button
        document.getElementById('exportReportBtn').addEventListener('click', () => {
            this.showExportModal();
        });

        // Export modal form
        document.getElementById('exportForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.exportReport();
        });

        // Close modal buttons
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideExportModal();
            });
        });
    }

    startMonitoring() {
        this.updateAllMetrics();
        setInterval(() => this.updateAllMetrics(), this.refreshInterval);
    }

    async updateAllMetrics() {
        try {
            const response = await fetch('/api/admin/health/metrics');
            const data = await response.json();

            if (data.success) {
                this.updateStatusCards(data.data.status);
                this.updateCharts(data.data.metrics);
                this.updateDetailedMetrics(data.data.detailed);
            }
        } catch (error) {
            console.error('Error updating metrics:', error);
            this.showError('Failed to update system metrics');
        }
    }

    updateStatusCards(status) {
        // Update server status
        document.querySelector('.status-card[data-type="server"] .status-value').textContent = status.server.status;
        document.querySelector('.status-card[data-type="server"] .status-value').className = 
            `status-value ${status.server.status.toLowerCase()}`;
        document.querySelector('.status-card[data-type="server"] .status-detail').textContent = 
            `Uptime: ${status.server.uptime}`;

        // Update database status
        document.querySelector('.status-card[data-type="database"] .status-value').textContent = status.database.status;
        document.querySelector('.status-card[data-type="database"] .status-value').className = 
            `status-value ${status.database.status.toLowerCase()}`;
        document.querySelector('.status-card[data-type="database"] .status-detail').textContent = 
            `Connections: ${status.database.connections}`;

        // Update cache status
        document.querySelector('.status-card[data-type="cache"] .status-value').textContent = status.cache.status;
        document.querySelector('.status-card[data-type="cache"] .status-value').className = 
            `status-value ${status.cache.status.toLowerCase()}`;
        document.querySelector('.status-card[data-type="cache"] .status-detail').textContent = 
            `Hit Rate: ${status.cache.hitRate}%`;

        // Update queue status
        document.querySelector('.status-card[data-type="queue"] .status-value').textContent = status.queue.status;
        document.querySelector('.status-card[data-type="queue"] .status-value').className = 
            `status-value ${status.queue.status.toLowerCase()}`;
        document.querySelector('.status-card[data-type="queue"] .status-detail').textContent = 
            `Pending Jobs: ${status.queue.pendingJobs}`;
    }

    updateCharts(metrics) {
        const now = new Date().toLocaleTimeString();

        // Update CPU chart
        this.updateChart('cpu', now, metrics.cpu.usage);

        // Update Memory chart
        this.updateChart('memory', now, metrics.memory.usage);

        // Update Disk chart
        this.updateChart('disk', now, metrics.disk.usage);

        // Update Network chart
        this.updateChart('network', now, metrics.network.traffic);
    }

    updateChart(chartId, label, value) {
        const chart = this.charts[chartId];
        const maxDataPoints = 20;

        chart.data.labels.push(label);
        chart.data.datasets[0].data.push(value);

        if (chart.data.labels.length > maxDataPoints) {
            chart.data.labels.shift();
            chart.data.datasets[0].data.shift();
        }

        chart.update();
    }

    updateDetailedMetrics(detailed) {
        // Update database performance
        this.updateDetailedTable('database', detailed.database);

        // Update cache performance
        this.updateDetailedTable('cache', detailed.cache);

        // Update queue performance
        this.updateDetailedTable('queue', detailed.queue);

        // Update error rates
        this.updateDetailedTable('errors', detailed.errors);
    }

    updateDetailedTable(section, data) {
        const tbody = document.querySelector(`.detailed-card[data-section="${section}"] tbody`);
        tbody.innerHTML = '';

        Object.entries(data).forEach(([key, value]) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${this.formatMetricName(key)}</td>
                <td>${this.formatMetricValue(value)}</td>
                <td>${this.getTrendIndicator(value.trend)}</td>
            `;
            tbody.appendChild(row);
        });
    }

    formatMetricName(name) {
        return name
            .replace(/([A-Z])/g, ' $1')
            .replace(/^./, str => str.toUpperCase());
    }

    formatMetricValue(value) {
        if (typeof value.current === 'number') {
            if (value.unit === 'bytes') {
                return this.formatBytes(value.current);
            }
            if (value.unit === 'percentage') {
                return value.current + '%';
            }
            if (value.unit === 'ms') {
                return value.current + 'ms';
            }
        }
        return value.current;
    }

    getTrendIndicator(trend) {
        if (trend > 0) {
            return `<span class="trend-indicator up">↑ ${trend}%</span>`;
        } else if (trend < 0) {
            return `<span class="trend-indicator down">↓ ${Math.abs(trend)}%</span>`;
        }
        return '<span class="trend-indicator">→ 0%</span>';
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

    updateMetricTimeRange(metric, range) {
        // Implement time range update logic
        console.log(`Updating ${metric} time range to ${range}`);
    }

    refreshSection(section) {
        // Implement section refresh logic
        console.log(`Refreshing ${section} section`);
    }

    showExportModal() {
        document.getElementById('exportModal').style.display = 'block';
    }

    hideExportModal() {
        document.getElementById('exportModal').style.display = 'none';
    }

    async exportReport() {
        const form = document.getElementById('exportForm');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        try {
            const response = await fetch('/api/admin/health/export', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `health-report-${new Date().toISOString()}.${data.format}`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                this.hideExportModal();
                this.showSuccess('Report exported successfully');
            } else {
                throw new Error('Export failed');
            }
        } catch (error) {
            console.error('Error exporting report:', error);
            this.showError('Failed to export report');
        }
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

// Initialize health monitoring when the page loads
document.addEventListener('DOMContentLoaded', () => {
    new HealthMonitoring();
}); 