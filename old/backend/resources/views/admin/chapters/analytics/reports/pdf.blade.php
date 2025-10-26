<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Chapter Analytics Report - {{ $chapter->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .header p {
            color: #7f8c8d;
            margin: 0;
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 18px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .metric {
            margin-bottom: 15px;
        }

        .metric-title {
            font-weight: bold;
            color: #34495e;
        }

        .metric-value {
            font-size: 16px;
            color: #2c3e50;
        }

        .metric-details {
            color: #7f8c8d;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .chart {
            margin: 20px 0;
            text-align: center;
        }

        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #7f8c8d;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $chapter->name }} - Analytics Report</h1>
        <p>Generated on {{ now()->format('F j, Y') }}</p>
        <p>Period: {{ $startDate->format('F j, Y') }} to {{ $endDate->format('F j, Y') }}</p>
    </div>

    <!-- Performance Metrics -->
    <div class="section">
        <h2 class="section-title">Performance Metrics</h2>
        
        <div class="metric">
            <div class="metric-title">Member Growth</div>
            <div class="metric-value">{{ number_format($data['performance']['member_growth']['growth_rate'], 1) }}%</div>
            <div class="metric-details">
                From {{ $data['performance']['member_growth']['start_count'] }} to {{ $data['performance']['member_growth']['end_count'] }} members
            </div>
        </div>

        <div class="metric">
            <div class="metric-title">Retention Rate</div>
            <div class="metric-value">{{ number_format($data['performance']['retention_rate']['retention_rate'], 1) }}%</div>
            <div class="metric-details">
                {{ $data['performance']['retention_rate']['active_members'] }} active out of {{ $data['performance']['retention_rate']['total_members'] }} members
            </div>
        </div>

        <div class="metric">
            <div class="metric-title">Event Attendance</div>
            <div class="metric-value">{{ number_format($data['performance']['event_attendance']['average_attendance'], 1) }}</div>
            <div class="metric-details">
                {{ $data['performance']['event_attendance']['total_attendance'] }} total attendance across {{ $data['performance']['event_attendance']['total_events'] }} events
            </div>
        </div>
    </div>

    <div class="page-break"></div>

    <!-- Member Analytics -->
    <div class="section">
        <h2 class="section-title">Member Analytics</h2>
        
        <div class="metric">
            <div class="metric-title">Total Members</div>
            <div class="metric-value">{{ $data['members']['total_members'] }}</div>
        </div>

        <h3>Member Roles Distribution</h3>
        <table>
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Count</th>
                    <th>Percentage</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['members']['member_roles'] as $role => $count)
                <tr>
                    <td>{{ $role }}</td>
                    <td>{{ $count }}</td>
                    <td>{{ number_format(($count / $data['members']['total_members']) * 100, 1) }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Engagement Metrics</h3>
        <table>
            <thead>
                <tr>
                    <th>Metric</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Event Participation</td>
                    <td>{{ number_format($data['members']['engagement_metrics']['event_participation'], 1) }}%</td>
                </tr>
                <tr>
                    <td>Document Engagement</td>
                    <td>{{ number_format($data['members']['engagement_metrics']['document_engagement'], 1) }}%</td>
                </tr>
                <tr>
                    <td>Chat Participation</td>
                    <td>{{ number_format($data['members']['engagement_metrics']['chat_participation'], 1) }}%</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="page-break"></div>

    <!-- Event Analytics -->
    <div class="section">
        <h2 class="section-title">Event Analytics</h2>
        
        <div class="metric">
            <div class="metric-title">Total Events</div>
            <div class="metric-value">{{ $data['events']['total_events'] }}</div>
        </div>

        <h3>Event Types Distribution</h3>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Count</th>
                    <th>Percentage</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['events']['event_types'] as $type => $count)
                <tr>
                    <td>{{ $type }}</td>
                    <td>{{ $count }}</td>
                    <td>{{ number_format(($count / $data['events']['total_events']) * 100, 1) }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Attendance Rates</h3>
        <table>
            <thead>
                <tr>
                    <th>Event Type</th>
                    <th>Average Attendance</th>
                    <th>Attendance Rate</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['events']['attendance_rates'] as $type => $rate)
                <tr>
                    <td>{{ $type }}</td>
                    <td>{{ number_format($rate['average_attendance'], 1) }}</td>
                    <td>{{ number_format($rate['attendance_rate'], 1) }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="page-break"></div>

    <!-- Document Analytics -->
    <div class="section">
        <h2 class="section-title">Document Analytics</h2>
        
        <div class="metric">
            <div class="metric-title">Total Documents</div>
            <div class="metric-value">{{ $data['documents']['total_documents'] }}</div>
        </div>

        <h3>Document Types Distribution</h3>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Count</th>
                    <th>Percentage</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['documents']['document_types'] as $type => $count)
                <tr>
                    <td>{{ $type }}</td>
                    <td>{{ $count }}</td>
                    <td>{{ number_format(($count / $data['documents']['total_documents']) * 100, 1) }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Usage Statistics</h3>
        <table>
            <thead>
                <tr>
                    <th>Metric</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Total Views</td>
                    <td>{{ $data['documents']['usage_statistics']['total_views'] }}</td>
                </tr>
                <tr>
                    <td>Total Downloads</td>
                    <td>{{ $data['documents']['usage_statistics']['total_downloads'] }}</td>
                </tr>
                <tr>
                    <td>Average Views per Document</td>
                    <td>{{ number_format($data['documents']['usage_statistics']['average_views'], 1) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>This report was automatically generated by the Chapter Analytics System.</p>
        <p>© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</body>
</html> 