class ReportManagement {
    constructor() {
        this.reports = [];
        this.currentPage = 1;
        this.perPage = 10;
        this.filters = {
            type: '',
            search: ''
        };
        this.sortBy = 'created_at';
        this.sortDirection = 'desc';
        this.charts = {};
        this.initializeEventListeners();
        this.loadReports();
    }

    initializeEventListeners() {
        // Filter event listeners
        document.getElementById('reportTypeFilter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadReports();
        });

        document.getElementById('reportSearch').addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadReports();
        }, 300));

        document.getElementById('reportSort').addEventListener('change', (e) => {
            const [field, direction] = e.target.value.split('_');
            this.sortBy = field;
            this.sortDirection = direction;
            this.loadReports();
        });

        // Form submission
        document.getElementById('reportForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleReportSubmit(e.target);
        });

        // Modal events
        const reportModal = document.getElementById('reportModal');
        reportModal.addEventListener('hidden.bs.modal', () => {
            this.resetReportForm();
        });
    }

    async loadReports() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.perPage,
                sort_by: this.sortBy,
                sort_direction: this.sortDirection,
                ...this.filters
            });

            const response = await fetch(`/api/reports?${queryParams}`);
            const data = await response.json();

            if (data.status === 'success') {
                this.reports = data.data.data;
                this.renderReports();
                this.renderPagination(data.data);
            }
        } catch (error) {
            console.error('Error loading reports:', error);
            showToast('Error loading reports', 'error');
        }
    }

    renderReports() {
        const container = document.getElementById('reportsContainer');
        container.innerHTML = '';

        this.reports.forEach(report => {
            const card = document.createElement('div');
            card.className = 'col-md-6 col-lg-4 mb-4';
            card.innerHTML = `
                <div class="report-card">
                    <div class="report-header">
                        <div class="report-type">
                            <i class="${report.type_icon}"></i>
                            <span>${report.type_label}</span>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-link" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="reportManagement.viewReport(${report.id})">
                                    <i class="fas fa-eye"></i> View
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="reportManagement.editReport(${report.id})">
                                    <i class="fas fa-edit"></i> Edit
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="reportManagement.deleteReport(${report.id})">
                                    <i class="fas fa-trash"></i> Delete
                                </a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="report-body">
                        <h6 class="report-title">${report.title}</h6>
                        <p class="report-description">${report.description || 'No description'}</p>
                    </div>
                    <div class="report-footer">
                        <div class="report-meta">
                            <span><i class="fas fa-clock"></i> ${report.last_generated_time}</span>
                        </div>
                        <div class="report-actions">
                            <button class="btn btn-sm btn-primary" onclick="reportManagement.generateReport(${report.id})">
                                <i class="fas fa-sync"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>
            `;
            container.appendChild(card);
        });
    }

    renderPagination(data) {
        const container = document.getElementById('paginationContainer');
        container.innerHTML = '';

        const totalPages = Math.ceil(data.total / data.per_page);
        if (totalPages <= 1) return;

        const pagination = document.createElement('nav');
        pagination.innerHTML = `
            <ul class="pagination justify-content-center">
                <li class="page-item ${this.currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="reportManagement.changePage(${this.currentPage - 1})">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                ${Array.from({ length: totalPages }, (_, i) => i + 1).map(page => `
                    <li class="page-item ${page === this.currentPage ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="reportManagement.changePage(${page})">${page}</a>
                    </li>
                `).join('')}
                <li class="page-item ${this.currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="reportManagement.changePage(${this.currentPage + 1})">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        `;
        container.appendChild(pagination);
    }

    async handleReportSubmit(form) {
        try {
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            if (data.type === 'custom') {
                data.parameters = {
                    metrics: Array.from(formData.getAll('metrics[]')),
                    date_range: {
                        start: formData.get('date_range_start'),
                        end: formData.get('date_range_end')
                    }
                };
            }

            const response = await fetch('/api/reports', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.status === 'success') {
                showToast('Report created successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('reportModal')).hide();
                this.loadReports();
            } else {
                showToast(result.message || 'Error creating report', 'error');
            }
        } catch (error) {
            console.error('Error creating report:', error);
            showToast('Error creating report', 'error');
        }
    }

    async viewReport(reportId) {
        try {
            const response = await fetch(`/api/reports/${reportId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const report = data.data;
                const modal = new bootstrap.Modal(document.getElementById('reportViewModal'));
                const content = document.getElementById('reportViewContent');

                content.innerHTML = `
                    <div class="report-view">
                        <div class="report-view-header">
                            <h5>${report.title}</h5>
                            <p class="text-muted">${report.description || 'No description'}</p>
                            <div class="report-meta">
                                <span><i class="fas fa-clock"></i> ${report.last_generated_time}</span>
                                <span><i class="fas fa-user"></i> ${report.creator?.name}</span>
                            </div>
                        </div>
                        <div class="report-view-body">
                            ${this.renderReportData(report)}
                        </div>
                    </div>
                `;

                modal.show();
            }
        } catch (error) {
            console.error('Error viewing report:', error);
            showToast('Error viewing report', 'error');
        }
    }

    renderReportData(report) {
        if (!report.data) {
            return '<div class="alert alert-info">No data available. Generate the report to view data.</div>';
        }

        switch (report.type) {
            case 'member_stats':
                return this.renderMemberStats(report.data);
            case 'event_stats':
                return this.renderEventStats(report.data);
            case 'financial_stats':
                return this.renderFinancialStats(report.data);
            case 'attendance_stats':
                return this.renderAttendanceStats(report.data);
            case 'custom':
                return this.renderCustomReport(report.data);
            default:
                return '<div class="alert alert-warning">Unknown report type</div>';
        }
    }

    renderMemberStats(data) {
        return `
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Total Members</span>
                                <span class="stat-value">${data.total_members}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Active Members</span>
                                <span class="stat-value">${data.active_members}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">New Members (30 days)</span>
                                <span class="stat-value">${data.new_members}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Gender Distribution</h6>
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Age Distribution</h6>
                            <canvas id="ageChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderEventStats(data) {
        return `
            <div class="row">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Total Events</span>
                                <span class="stat-value">${data.total_events}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Upcoming Events</span>
                                <span class="stat-value">${data.upcoming_events}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Past Events</span>
                                <span class="stat-value">${data.past_events}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Avg. Attendance</span>
                                <span class="stat-value">${data.average_attendance}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Event Types Distribution</h6>
                            <canvas id="eventTypesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderFinancialStats(data) {
        return `
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Total Revenue</span>
                                <span class="stat-value">$${data.total_revenue.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Total Expenses</span>
                                <span class="stat-value">$${data.total_expenses.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Net Balance</span>
                                <span class="stat-value">$${data.net_balance.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Revenue by Category</h6>
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Monthly Trends</h6>
                            <canvas id="trendsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderAttendanceStats(data) {
        return `
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Total Attendance</span>
                                <span class="stat-value">${data.total_attendance}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="stat-item">
                                <span class="stat-label">Avg. Attendance per Event</span>
                                <span class="stat-value">${data.average_attendance_per_event}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Attendance Trends</h6>
                            <canvas id="attendanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderCustomReport(data) {
        let html = '<div class="row">';
        
        Object.entries(data).forEach(([key, value]) => {
            if (key !== 'date_range') {
                html += `
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="stat-item">
                                    <span class="stat-label">${this.formatCustomMetricLabel(key)}</span>
                                    <span class="stat-value">${this.formatCustomMetricValue(value)}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }
        });

        html += '</div>';

        if (data.date_range) {
            html += `
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="card-title">Date Range</h6>
                                <p>From ${data.date_range.start} to ${data.date_range.end}</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        return html;
    }

    formatCustomMetricLabel(key) {
        return key.split('_')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }

    formatCustomMetricValue(value) {
        if (typeof value === 'number') {
            return value.toFixed(2);
        }
        return value;
    }

    async generateReport(reportId) {
        try {
            const response = await fetch(`/api/reports/${reportId}/generate`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast('Report generated successfully', 'success');
                this.loadReports();
            } else {
                showToast(data.message || 'Error generating report', 'error');
            }
        } catch (error) {
            console.error('Error generating report:', error);
            showToast('Error generating report', 'error');
        }
    }

    async editReport(reportId) {
        try {
            const response = await fetch(`/api/reports/${reportId}`);
            const data = await response.json();

            if (data.status === 'success') {
                const report = data.data;
                const form = document.getElementById('reportForm');
                
                form.querySelector('[name="title"]').value = report.title;
                form.querySelector('[name="description"]').value = report.description || '';
                form.querySelector('[name="type"]').value = report.type;

                if (report.type === 'custom' && report.parameters) {
                    const metrics = report.parameters.metrics || [];
                    metrics.forEach(metric => {
                        const checkbox = form.querySelector(`[name="metrics[]"][value="${metric}"]`);
                        if (checkbox) checkbox.checked = true;
                    });

                    if (report.parameters.date_range) {
                        form.querySelector('[name="date_range_start"]').value = report.parameters.date_range.start;
                        form.querySelector('[name="date_range_end"]').value = report.parameters.date_range.end;
                    }
                }

                const modal = new bootstrap.Modal(document.getElementById('reportModal'));
                modal.show();
            }
        } catch (error) {
            console.error('Error editing report:', error);
            showToast('Error editing report', 'error');
        }
    }

    async deleteReport(reportId) {
        if (!confirm('Are you sure you want to delete this report?')) return;

        try {
            const response = await fetch(`/api/reports/${reportId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.status === 'success') {
                showToast('Report deleted successfully', 'success');
                this.loadReports();
            } else {
                showToast(data.message || 'Error deleting report', 'error');
            }
        } catch (error) {
            console.error('Error deleting report:', error);
            showToast('Error deleting report', 'error');
        }
    }

    changePage(page) {
        this.currentPage = page;
        this.loadReports();
    }

    resetReportForm() {
        const form = document.getElementById('reportForm');
        form.reset();
        form.querySelector('[name="type"]').dispatchEvent(new Event('change'));
    }
}

// Initialize the report management system
const reportManagement = new ReportManagement(); 