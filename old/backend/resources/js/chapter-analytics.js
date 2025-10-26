// Chapter Analytics JavaScript
class ChapterAnalytics {
    constructor() {
        this.charts = {};
        this.websocket = null;
        this.initializeWebSocket();
        this.initializeCharts();
        this.initializeEventListeners();
    }

    initializeWebSocket() {
        // Connect to WebSocket for real-time updates
        this.websocket = new WebSocket(`ws://${window.location.host}/ws/chapter-analytics`);

        this.websocket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            this.handleRealtimeUpdate(data);
        };

        this.websocket.onclose = () => {
            console.log('WebSocket connection closed. Attempting to reconnect...');
            setTimeout(() => this.initializeWebSocket(), 5000);
        };
    }

    initializeCharts() {
        // Initialize all charts with empty data
        this.initializeActivityFrequencyChart();
        this.initializeResponseRatesChart();
        this.initializeAttendanceRatesChart();
        this.initializeEventTypesChart();
        this.initializeConnectionAnalysisChart();
        this.initializeActivityImpactChart();
        this.initializeDocumentUsageChart();
        this.initializeContentEffectivenessChart();
        this.initializeAnnouncementImpactChart();
        this.initializeChatActivityChart();
    }

    initializeEventListeners() {
        // Date range filter form submission
        const dateRangeForm = document.querySelector('#dateRangeForm');
        if (dateRangeForm) {
            dateRangeForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.updateDateRange();
            });
        }

        // Export report form submission
        const exportForm = document.querySelector('#exportForm');
        if (exportForm) {
            exportForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.exportReport();
            });
        }

        // Chart type toggles
        document.querySelectorAll('.chart-type-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                this.updateChartType(e.target.dataset.chartId, e.target.value);
            });
        });
    }

    handleRealtimeUpdate(data) {
        switch (data.type) {
            case 'member_activity':
                this.updateMemberActivity(data);
                break;
            case 'event_update':
                this.updateEventData(data);
                break;
            case 'document_usage':
                this.updateDocumentUsage(data);
                break;
            case 'chat_activity':
                this.updateChatActivity(data);
                break;
        }
    }

    updateDateRange() {
        const startDate = document.querySelector('#start_date').value;
        const endDate = document.querySelector('#end_date').value;

        fetch(`/api/chapters/${chapterId}/analytics/update-range`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ start_date: startDate, end_date: endDate })
        })
        .then(response => response.json())
        .then(data => {
            this.updateAllCharts(data);
        })
        .catch(error => {
            console.error('Error updating date range:', error);
            this.showError('Failed to update date range');
        });
    }

    exportReport() {
        const reportType = document.querySelector('#report_type').value;
        const format = document.querySelector('#format').value;

        window.location.href = `/api/chapters/${chapterId}/analytics/export?type=${reportType}&format=${format}`;
    }

    updateChartType(chartId, type) {
        if (this.charts[chartId]) {
            this.charts[chartId].destroy();
            this.charts[chartId] = this.createChart(chartId, type);
        }
    }

    // Chart Initialization Methods
    initializeActivityFrequencyChart() {
        const ctx = document.getElementById('activityFrequencyChart');
        if (ctx) {
            this.charts.activityFrequency = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Daily Activities',
                        data: [],
                        borderColor: '#007bff',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    initializeResponseRatesChart() {
        const ctx = document.getElementById('responseRatesChart');
        if (ctx) {
            this.charts.responseRates = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Response Rate',
                        data: [],
                        backgroundColor: '#28a745'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }
    }

    // Add similar initialization methods for other charts...

    // Update Methods
    updateMemberActivity(data) {
        // Update member activity charts and statistics
        this.updateActivityFrequencyChart(data.activity_frequency);
        this.updateResponseRatesChart(data.response_rates);
    }

    updateEventData(data) {
        // Update event-related charts and statistics
        this.updateAttendanceRatesChart(data.attendance_rates);
        this.updateEventTypesChart(data.event_types);
    }

    updateDocumentUsage(data) {
        // Update document-related charts and statistics
        this.updateDocumentUsageChart(data.usage_statistics);
        this.updateContentEffectivenessChart(data.content_effectiveness);
    }

    updateChatActivity(data) {
        // Update chat-related charts and statistics
        this.updateChatActivityChart(data.chat_activity);
    }

    // Chart Update Methods
    updateActivityFrequencyChart(data) {
        if (this.charts.activityFrequency) {
            this.charts.activityFrequency.data.labels = data.dates;
            this.charts.activityFrequency.data.datasets[0].data = data.counts;
            this.charts.activityFrequency.update();
        }
    }

    updateResponseRatesChart(data) {
        if (this.charts.responseRates) {
            this.charts.responseRates.data.labels = data.types;
            this.charts.responseRates.data.datasets[0].data = data.rates;
            this.charts.responseRates.update();
        }
    }

    // Add similar update methods for other charts...

    // Utility Methods
    showError(message) {
        // Implement error notification
        const errorDiv = document.createElement('div');
        errorDiv.className = 'alert alert-danger';
        errorDiv.textContent = message;
        document.querySelector('.container-fluid').prepend(errorDiv);
        setTimeout(() => errorDiv.remove(), 5000);
    }

    showSuccess(message) {
        // Implement success notification
        const successDiv = document.createElement('div');
        successDiv.className = 'alert alert-success';
        successDiv.textContent = message;
        document.querySelector('.container-fluid').prepend(successDiv);
        setTimeout(() => successDiv.remove(), 5000);
    }
}

// Initialize analytics when document is ready
document.addEventListener('DOMContentLoaded', () => {
    window.chapterAnalytics = new ChapterAnalytics();
}); 