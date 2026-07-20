<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Analytics Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #1e293b;
            margin: 0;
        }
        
        .header p {
            color: #64748b;
            margin: 5px 0 0 0;
        }
        
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .summary-card h3 {
            margin: 0 0 10px 0;
            color: #64748b;
            font-size: 14px;
            text-transform: uppercase;
        }
        
        .summary-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #1e293b;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #e2e8f0;
            padding: 12px;
            text-align: left;
        }
        
        th {
            background: #f1f5f9;
            font-weight: 600;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #1e293b;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            color: #64748b;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Analytics Report</h1>
        <p>{{ $startDate }} to {{ $endDate }}</p>
        <p>Generated on {{ now()->format('F j, Y') }}</p>
    </div>
    
    <div class="summary">
        <div class="summary-card">
            <h3>Total Bookings</h3>
            <div class="value">{{ $totalBookings }}</div>
        </div>
        <div class="summary-card">
            <h3>Total Revenue</h3>
            <div class="value">${{ number_format($totalRevenue, 2) }}</div>
        </div>
        <div class="summary-card">
            <h3>Avg Order Value</h3>
            <div class="value">${{ number_format($avgOrderValue, 2) }}</div>
        </div>
        <div class="summary-card">
            <h3>Days in Period</h3>
            <div class="value">{{ $metrics->count() }}</div>
        </div>
    </div>
    
    <div class="section">
        <h2>Daily Metrics</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Bookings</th>
                    <th>Revenue</th>
                    <th>Confirmed</th>
                    <th>Pending</th>
                    <th>Cancelled</th>
                    <th>Completed</th>
                </tr>
            </thead>
            <tbody>
                @foreach($metrics as $metric)
                <tr>
                    <td>{{ $metric->date->format('Y-m-d') }}</td>
                    <td>{{ $metric->total_bookings }}</td>
                    <td>${{ number_format($metric->total_revenue, 2) }}</td>
                    <td>{{ $metric->confirmed_bookings }}</td>
                    <td>{{ $metric->pending_bookings }}</td>
                    <td>{{ $metric->cancelled_bookings }}</td>
                    <td>{{ $metric->completed_bookings }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <div class="footer">
        <p>This report was generated automatically by the Tourism Analytics System.</p>
    </div>
</body>
</html>
