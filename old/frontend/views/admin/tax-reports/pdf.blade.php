<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tax Report - {{ $taxReport->tax_year }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .header p {
            margin: 5px 0;
        }
        .section {
            margin-bottom: 20px;
        }
        .section h2 {
            font-size: 16px;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f0f0f0;
        }
        .total-row {
            font-weight: bold;
            background-color: #f0f0f0;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Tax Deduction Report</h1>
        <p>Tax Year: {{ $taxReport->tax_year }}</p>
        <p>Generated on: {{ $taxReport->formatted_generated_at }}</p>
    </div>

    <div class="section">
        <h2>Member Information</h2>
        <table>
            <tr>
                <th>Name</th>
                <td>{{ $member->name }}</td>
            </tr>
            <tr>
                <th>Email</th>
                <td>{{ $member->email }}</td>
            </tr>
            <tr>
                <th>Address</th>
                <td>{{ $member->address }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Summary</h2>
        <table>
            <tr>
                <th>Total Contributions</th>
                <td>{{ $taxReport->total_contributions }}</td>
            </tr>
            <tr>
                <th>Total Amount</th>
                <td>{{ $taxReport->formatted_total_amount }}</td>
            </tr>
            <tr>
                <th>Tax Deductible Contributions</th>
                <td>{{ $taxReport->tax_deductible_contributions }}</td>
            </tr>
            <tr>
                <th>Tax Deductible Amount</th>
                <td>{{ $taxReport->formatted_tax_deductible_amount }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Contribution Breakdown by Type</h2>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Count</th>
                    <th>Total Amount</th>
                    <th>Tax Deductible Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($contributionBreakdown as $type => $data)
                <tr>
                    <td>{{ $type }}</td>
                    <td>{{ $data['count'] }}</td>
                    <td>${{ number_format($data['total_amount'], 2) }}</td>
                    <td>${{ number_format($data['tax_deductible_amount'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Monthly Breakdown</h2>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Count</th>
                    <th>Total Amount</th>
                    <th>Tax Deductible Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyBreakdown as $month => $data)
                <tr>
                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</td>
                    <td>{{ $data['count'] }}</td>
                    <td>${{ number_format($data['total_amount'], 2) }}</td>
                    <td>${{ number_format($data['tax_deductible_amount'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Contribution Details</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Tax Deductible</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @foreach($taxReport->contribution_details as $contribution)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($contribution['payment_date'])->format('M d, Y') }}</td>
                    <td>{{ $contribution['type'] }}</td>
                    <td>${{ number_format($contribution['amount'], 2) }}</td>
                    <td>{{ $contribution['is_tax_deductible'] ? 'Yes' : 'No' }}</td>
                    <td>{{ $contribution['description'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>This is an official tax deduction report generated by the system.</p>
        <p>Please keep this document for your tax records.</p>
    </div>
</body>
</html> 