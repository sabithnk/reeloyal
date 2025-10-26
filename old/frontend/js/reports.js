// API Base URL
const API_BASE_URL = '/api';

// Chart.js Configuration
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#666';
Chart.defaults.borderColor = '#eee';

// State Management
let currentDateRange = {
    start: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000),
    end: new Date()
};

// Authentication
function getAuthHeaders() {
    const token = localStorage.getItem('auth_token');
    return {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
    };
}

// Error handling
function showError(message) {
    // Implement your error notification system here
    console.error(message);
    alert(message);
}

function showSuccess(message) {
    // Implement your success notification system here
    console.log(message);
    alert(message);
}

// Initialize the page
document.addEventListener('DOMContentLoaded', () => {
    initializeDateRange();
    initializeCharts();
    loadReports();
    initializeEventListeners();
});

// Initialize date range
function initializeDateRange() {
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');

    startDateInput.value = currentDateRange.start.toISOString().split('T')[0];
    endDateInput.value = currentDateRange.end.toISOString().split('T')[0];
}

// Initialize charts
function initializeCharts() {
    // Summary card charts
    initializeSummaryCharts();
    
    // Detailed report charts
    initializeDetailedCharts();
}

// Initialize summary charts
function initializeSummaryCharts() {
    const summaryCharts = {
        revenue: document.getElementById('revenueChart'),
        users: document.getElementById('usersChart'),
        transactions: document.getElementById('transactionsChart'),
        avgTransaction: document.getElementById('avgTransactionChart')
    };

    Object.entries(summaryCharts).forEach(([key, canvas]) => {
        if (canvas) {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        borderColor: getChartColor(key),
                        borderWidth: 2,
                        tension: 0.4,
                        pointRadius: 0
                    }]
                },
                options: getSummaryChartOptions()
            });
        }
    });
}

// Initialize detailed charts
function initializeDetailedCharts() {
    const detailedCharts = {
        revenueAnalysis: document.getElementById('revenueAnalysisChart'),
        userActivity: document.getElementById('userActivityChart'),
        businessPerformance: document.getElementById('businessPerformanceChart'),
        chapterAnalytics: document.getElementById('chapterAnalyticsChart')
    };

    Object.entries(detailedCharts).forEach(([key, canvas]) => {
        if (canvas) {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: getChartLabel(key),
                        data: [],
                        borderColor: getChartColor(key),
                        backgroundColor: getChartColor(key, 0.1),
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: getDetailedChartOptions()
            });
        }
    });
}

// Load reports data
async function loadReports() {
    try {
        const queryParams = new URLSearchParams({
            start_date: currentDateRange.start.toISOString(),
            end_date: currentDateRange.end.toISOString()
        });

        const response = await fetch(`${API_BASE_URL}/reports?${queryParams}`, {
            headers: getAuthHeaders()
        });

        const data = await response.json();

        if (response.ok) {
            updateSummaryCards(data.summary);
            updateDetailedCharts(data.detailed);
            updateDataTables(data.tables);
        } else {
            showError(data.message || 'Failed to load reports');
        }
    } catch (error) {
        showError('Error loading reports');
    }
}

// Update summary cards
function updateSummaryCards(summary) {
    // Update card values
    document.querySelector('.card:nth-child(1) .card-value').textContent = formatCurrency(summary.revenue);
    document.querySelector('.card:nth-child(2) .card-value').textContent = formatNumber(summary.activeUsers);
    document.querySelector('.card:nth-child(3) .card-value').textContent = formatNumber(summary.transactions);
    document.querySelector('.card:nth-child(4) .card-value').textContent = formatCurrency(summary.avgTransaction);

    // Update trends
    updateTrends(summary.trends);
}

// Update detailed charts
function updateDetailedCharts(detailed) {
    Object.entries(detailed).forEach(([key, data]) => {
        const chart = Chart.getChart(getChartId(key));
        if (chart) {
            chart.data.labels = data.labels;
            chart.data.datasets[0].data = data.values;
            chart.update();
        }
    });
}

// Update data tables
function updateDataTables(tables) {
    // Update top businesses table
    const businessesTable = document.getElementById('topBusinessesTable');
    if (businessesTable) {
        businessesTable.innerHTML = tables.topBusinesses.map(business => `
            <tr>
                <td>
                    <div class="entity-info">
                        <img src="${business.logo || '/images/default-business.png'}" alt="${business.name}">
                        <div class="entity-details">
                            <span class="entity-name">${business.name}</span>
                            <span class="entity-type">${business.type}</span>
                        </div>
                    </div>
                </td>
                <td>${formatCurrency(business.revenue)}</td>
                <td>${formatNumber(business.transactions)}</td>
                <td>${formatNumber(business.customers)}</td>
                <td>
                    <span class="trend ${business.growth >= 0 ? 'positive' : 'negative'}">
                        <i class="fas fa-arrow-${business.growth >= 0 ? 'up' : 'down'}"></i>
                        ${Math.abs(business.growth)}%
                    </span>
                </td>
            </tr>
        `).join('');
    }

    // Update top chapters table
    const chaptersTable = document.getElementById('topChaptersTable');
    if (chaptersTable) {
        chaptersTable.innerHTML = tables.topChapters.map(chapter => `
            <tr>
                <td>
                    <div class="entity-info">
                        <img src="${chapter.logo || '/images/default-chapter.png'}" alt="${chapter.name}">
                        <div class="entity-details">
                            <span class="entity-name">${chapter.name}</span>
                            <span class="entity-type">${chapter.type}</span>
                        </div>
                    </div>
                </td>
                <td>${formatNumber(chapter.members)}</td>
                <td>${formatCurrency(chapter.revenue)}</td>
                <td>${formatNumber(chapter.transactions)}</td>
                <td>
                    <span class="trend ${chapter.growth >= 0 ? 'positive' : 'negative'}">
                        <i class="fas fa-arrow-${chapter.growth >= 0 ? 'up' : 'down'}"></i>
                        ${Math.abs(chapter.growth)}%
                    </span>
                </td>
            </tr>
        `).join('');
    }
}

// Initialize event listeners
function initializeEventListeners() {
    // Date range buttons
    document.querySelectorAll('.btn-range').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.btn-range').forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');
            
            const days = parseInt(button.dataset.range);
            currentDateRange.end = new Date();
            currentDateRange.start = new Date(Date.now() - days * 24 * 60 * 60 * 1000);
            
            initializeDateRange();
            loadReports();
        });
    });

    // Custom date range
    document.querySelector('.btn-apply-range').addEventListener('click', () => {
        const startDate = new Date(document.getElementById('startDate').value);
        const endDate = new Date(document.getElementById('endDate').value);

        if (startDate > endDate) {
            showError('Start date cannot be after end date');
            return;
        }

        currentDateRange.start = startDate;
        currentDateRange.end = endDate;
        loadReports();
    });

    // Metric selectors
    document.querySelectorAll('select[id$="Metric"]').forEach(select => {
        select.addEventListener('change', () => {
            loadReports();
        });
    });

    // Export buttons
    document.querySelectorAll('.btn-export, .btn-export-section').forEach(button => {
        button.addEventListener('click', (e) => {
            const section = e.target.closest('.report-section, .table-section');
            exportReport(section ? section.querySelector('h2').textContent : 'Full Report');
        });
    });

    // Refresh button
    document.querySelector('.btn-refresh').addEventListener('click', () => {
        loadReports();
    });
}

// Export report
async function exportReport(section) {
    try {
        const queryParams = new URLSearchParams({
            start_date: currentDateRange.start.toISOString(),
            end_date: currentDateRange.end.toISOString(),
            section: section
        });

        const response = await fetch(`${API_BASE_URL}/reports/export?${queryParams}`, {
            headers: getAuthHeaders()
        });

        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `report-${section.toLowerCase().replace(/\s+/g, '-')}-${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
        } else {
            const data = await response.json();
            showError(data.message || 'Failed to export report');
        }
    } catch (error) {
        showError('Error exporting report');
    }
}

// Utility functions
function getChartColor(key, alpha = 1) {
    const colors = {
        revenue: `rgba(24, 144, 255, ${alpha})`,
        users: `rgba(82, 196, 26, ${alpha})`,
        transactions: `rgba(250, 140, 22, ${alpha})`,
        avgTransaction: `rgba(114, 46, 209, ${alpha})`
    };
    return colors[key] || `rgba(24, 144, 255, ${alpha})`;
}

function getChartLabel(key) {
    const labels = {
        revenueAnalysis: 'Revenue',
        userActivity: 'User Activity',
        businessPerformance: 'Business Performance',
        chapterAnalytics: 'Chapter Analytics'
    };
    return labels[key] || key;
}

function getChartId(key) {
    return `${key}Chart`;
}

function getSummaryChartOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                display: false
            },
            y: {
                display: false
            }
        },
        elements: {
            line: {
                tension: 0.4
            }
        }
    };
}

function getDetailedChartOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: '#f5f5f5'
                }
            }
        }
    };
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatNumber(number) {
    return new Intl.NumberFormat('en-US').format(number);
}

function updateTrends(trends) {
    Object.entries(trends).forEach(([key, value], index) => {
        const trendElement = document.querySelector(`.card:nth-child(${index + 1}) .trend`);
        if (trendElement) {
            trendElement.className = `trend ${value >= 0 ? 'positive' : 'negative'}`;
            trendElement.innerHTML = `
                <i class="fas fa-arrow-${value >= 0 ? 'up' : 'down'}"></i>
                ${Math.abs(value)}%
            `;
        }
    });
} 