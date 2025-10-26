@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Generate Custom Report</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('chapters.analytics.custom-report', $chapter) }}" method="POST" id="customReportForm">
                        @csrf
                        
                        <!-- Date Range -->
                        <div class="form-group">
                            <label for="date_range">Date Range</label>
                            <select class="form-control" id="date_range" name="date_range">
                                <option value="last_7_days">Last 7 Days</option>
                                <option value="last_30_days">Last 30 Days</option>
                                <option value="last_90_days">Last 90 Days</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>

                        <div class="form-group custom-date-range" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date">
                                </div>
                                <div class="col-md-6">
                                    <label for="end_date">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date">
                                </div>
                            </div>
                        </div>

                        <!-- Report Sections -->
                        <div class="form-group">
                            <label>Report Sections</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="section_performance" name="sections[]" value="performance" checked>
                                <label class="custom-control-label" for="section_performance">Performance Metrics</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="section_members" name="sections[]" value="members" checked>
                                <label class="custom-control-label" for="section_members">Member Analytics</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="section_events" name="sections[]" value="events" checked>
                                <label class="custom-control-label" for="section_events">Event Analytics</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="section_documents" name="sections[]" value="documents" checked>
                                <label class="custom-control-label" for="section_documents">Document Analytics</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="section_communication" name="sections[]" value="communication" checked>
                                <label class="custom-control-label" for="section_communication">Communication Analytics</label>
                            </div>
                        </div>

                        <!-- Metrics Selection -->
                        <div class="form-group">
                            <label>Metrics to Include</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <h5>Performance Metrics</h5>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_growth" name="metrics[]" value="growth" checked>
                                        <label class="custom-control-label" for="metric_growth">Member Growth</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_retention" name="metrics[]" value="retention" checked>
                                        <label class="custom-control-label" for="metric_retention">Retention Rate</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h5>Engagement Metrics</h5>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_events" name="metrics[]" value="event_participation" checked>
                                        <label class="custom-control-label" for="metric_events">Event Participation</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_documents" name="metrics[]" value="document_engagement" checked>
                                        <label class="custom-control-label" for="metric_documents">Document Engagement</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h5>Communication Metrics</h5>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_chat" name="metrics[]" value="chat_participation" checked>
                                        <label class="custom-control-label" for="metric_chat">Chat Participation</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="metric_announcements" name="metrics[]" value="announcement_engagement" checked>
                                        <label class="custom-control-label" for="metric_announcements">Announcement Engagement</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Report Format -->
                        <div class="form-group">
                            <label for="format">Report Format</label>
                            <select class="form-control" id="format" name="format">
                                <option value="pdf">PDF</option>
                                <option value="excel">Excel</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>

                        <!-- Additional Options -->
                        <div class="form-group">
                            <label>Additional Options</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="include_charts" name="include_charts" checked>
                                <label class="custom-control-label" for="include_charts">Include Charts and Graphs</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="include_comparison" name="include_comparison">
                                <label class="custom-control-label" for="include_comparison">Include Period Comparison</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="include_recommendations" name="include_recommendations" checked>
                                <label class="custom-control-label" for="include_recommendations">Include Recommendations</label>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-file-export"></i> Generate Report
                            </button>
                            <a href="{{ route('chapters.analytics.dashboard', $chapter) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle date range selection
    const dateRangeSelect = document.getElementById('date_range');
    const customDateRange = document.querySelector('.custom-date-range');

    dateRangeSelect.addEventListener('change', function() {
        if (this.value === 'custom') {
            customDateRange.style.display = 'block';
        } else {
            customDateRange.style.display = 'none';
        }
    });

    // Form validation
    const form = document.getElementById('customReportForm');
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Validate date range
        if (dateRangeSelect.value === 'custom') {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;

            if (!startDate || !endDate) {
                alert('Please select both start and end dates for custom range.');
                return;
            }

            if (new Date(startDate) > new Date(endDate)) {
                alert('Start date cannot be later than end date.');
                return;
            }
        }

        // Validate sections
        const sections = document.querySelectorAll('input[name="sections[]"]:checked');
        if (sections.length === 0) {
            alert('Please select at least one report section.');
            return;
        }

        // Submit form if validation passes
        this.submit();
    });
});
</script>
@endpush 