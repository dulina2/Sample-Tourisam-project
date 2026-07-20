@extends('layouts.app')

@section('title', 'Analytics Dashboard')

@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
<link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
<style>
    .analytics-container {
        padding: 20px;
    }
    
    .kpi-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    
    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    }
    
    .kpi-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: #1e293b;
    }
    
    .kpi-label {
        font-size: 0.875rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .kpi-change {
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .kpi-change.positive {
        color: #10b981;
    }
    
    .kpi-change.negative {
        color: #ef4444;
    }
    
    .chart-container {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        height: 400px;
    }
    
    .insight-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 16px;
        border-left: 4px solid #3b82f6;
    }
    
    .insight-card.critical {
        border-left-color: #ef4444;
    }
    
    .insight-card.warning {
        border-left-color: #f59e0b;
    }
    
    .insight-card.info {
        border-left-color: #3b82f6;
    }
    
    #map {
        width: 100%;
        height: 400px;
        border-radius: 12px;
    }
    
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }
    
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3b82f6;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .date-range-picker {
        display: flex;
        gap: 12px;
        align-items: center;
    }
    
    .export-buttons {
        display: flex;
        gap: 8px;
    }
</style>
@endsection

@section('content')
<div class="analytics-container">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Analytics Dashboard</h1>
        
        <div class="flex items-center gap-4">
            <!-- Date Range Selector -->
            <div class="date-range-picker">
                <input type="text" id="startDate" class="form-input rounded-lg border-gray-300 px-4 py-2" placeholder="Start Date">
                <span class="text-gray-500">to</span>
                <input type="text" id="endDate" class="form-input rounded-lg border-gray-300 px-4 py-2" placeholder="End Date">
                <button id="applyDateRange" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    Apply
                </button>
            </div>
            
            <!-- Export Buttons -->
            <div class="export-buttons">
                <button onclick="exportData('excel')" class="bg-green-600 text-white px-3 py-2 rounded-lg hover:bg-green-700 transition text-sm">
                    Excel
                </button>
                <button onclick="exportData('csv')" class="bg-blue-600 text-white px-3 py-2 rounded-lg hover:bg-blue-700 transition text-sm">
                    CSV
                </button>
                <button onclick="exportData('pdf')" class="bg-red-600 text-white px-3 py-2 rounded-lg hover:bg-red-700 transition text-sm">
                    PDF
                </button>
            </div>
        </div>
    </div>
    
    <!-- Period Comparison Toggle -->
    <div class="mb-6 flex items-center gap-4">
        <span class="text-gray-600 font-medium">Compare with:</span>
        <select id="comparisonPeriod" class="form-input rounded-lg border-gray-300 px-4 py-2">
            <option value="none">No Comparison</option>
            <option value="previous_period">Previous Period</option>
            <option value="month_over_month">Month over Month</option>
            <option value="year_over_year">Year over Year</option>
        </select>
    </div>
    
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="kpi-card">
            <div class="kpi-label">Total Bookings</div>
            <div class="kpi-value" id="totalBookings">0</div>
            <div class="kpi-change" id="bookingGrowth">--</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-label">Total Revenue</div>
            <div class="kpi-value" id="totalRevenue">$0</div>
            <div class="kpi-change" id="revenueGrowth">--</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-label">Conversion Rate</div>
            <div class="kpi-value" id="conversionRate">0%</div>
            <div class="kpi-change" id="conversionGrowth">--</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-label">Avg Order Value</div>
            <div class="kpi-value" id="avgOrderValue">$0</div>
            <div class="kpi-change" id="aovGrowth">--</div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Booking Trends Chart -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Booking Trends</h3>
            <div id="bookingTrendsChart" style="height: 350px;"></div>
        </div>
        
        <!-- Revenue Chart -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Revenue Trends</h3>
            <div id="revenueChart" style="height: 350px;"></div>
        </div>
    </div>
    
    <!-- Forecast Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Demand Forecast -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Demand Forecast (90 Days)</h3>
            <div id="demandForecastChart" style="height: 350px;"></div>
        </div>
        
        <!-- Revenue Forecast -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Revenue Forecast (Monthly)</h3>
            <div id="revenueForecastChart" style="height: 350px;"></div>
        </div>
    </div>
    
    <!-- Category and Destination Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Category Breakdown -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Bookings by Category</h3>
            <div id="categoryChart" style="height: 350px;"></div>
        </div>
        
        <!-- Destination Performance -->
        <div class="chart-container">
            <h3 class="text-lg font-semibold mb-4">Top Destinations</h3>
            <div id="destinationChart" style="height: 350px;"></div>
        </div>
    </div>
    
    <!-- Geographic Heatmap -->
    <div class="chart-container mb-8">
        <h3 class="text-lg font-semibold mb-4">Geographic Distribution</h3>
        <div id="map"></div>
    </div>
    
    <!-- AI Insights -->
    <div class="mb-8">
        <h3 class="text-lg font-semibold mb-4">AI-Generated Insights</h3>
        <div id="insightsContainer">
            <!-- Insights will be loaded here -->
        </div>
    </div>
    
    <!-- Customer Predictions -->
    <div class="chart-container mb-8">
        <h3 class="text-lg font-semibold mb-4">Customer Behavior Predictions</h3>
        <div class="mb-4">
            <select id="predictionFilter" class="form-input rounded-lg border-gray-300 px-4 py-2">
                <option value="all">All Customers</option>
                <option value="high_likelihood">High Booking Likelihood</option>
                <option value="high_churn">High Churn Risk</option>
                <option value="high_value">High Value Customers</option>
            </select>
        </div>
        <div id="customerPredictionsTable" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Booking Likelihood</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Churn Risk</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Predicted LTV</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Next Purchase</th>
                    </tr>
                </thead>
                <tbody id="customerPredictionsBody" class="bg-white divide-y divide-gray-200">
                    <!-- Data will be loaded here -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="spinner"></div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
    // Initialize date pickers
    const startDatePicker = flatpickr('#startDate', {
        dateFormat: 'Y-m-d',
        defaultDate: '{{ now()->subDays(30)->toDateString() }}',
        maxDate: 'today'
    });
    
    const endDatePicker = flatpickr('#endDate', {
        dateFormat: 'Y-m-d',
        defaultDate: '{{ now()->toDateString() }}',
        maxDate: 'today'
    });
    
    // Initialize charts
    let bookingTrendsChart, revenueChart, demandForecastChart, revenueForecastChart, categoryChart, destinationChart;
    let map;
    
    // Initialize Mapbox
    mapboxgl.accessToken = '{{ env("MAPBOX_ACCESS_TOKEN", "") }}';
    
    // Load dashboard data
    async function loadDashboardData() {
        showLoading();
        
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        try {
            // Load KPIs
            await loadKPIs(startDate, endDate);
            
            // Load charts
            await Promise.all([
                loadBookingTrends(startDate, endDate),
                loadRevenueChart(startDate, endDate),
                loadDemandForecast(),
                loadRevenueForecast(),
                loadCategoryBreakdown(startDate, endDate),
                loadDestinationPerformance(),
                loadGeographicData(),
                loadInsights(),
                loadCustomerPredictions()
            ]);
            
        } catch (error) {
            console.error('Error loading dashboard data:', error);
        } finally {
            hideLoading();
        }
    }
    
    // Load KPIs
    async function loadKPIs(startDate, endDate) {
        const response = await axios.get('/api/analytics/dashboard/kpis', {
            params: { start_date: startDate, end_date: endDate }
        });
        
        const data = response.data;
        
        document.getElementById('totalBookings').textContent = data.total_bookings.toLocaleString();
        document.getElementById('totalRevenue').textContent = '$' + data.total_revenue.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('conversionRate').textContent = data.conversion_rate.toFixed(1) + '%';
        document.getElementById('avgOrderValue').textContent = '$' + data.avg_order_value.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        
        // Update growth indicators
        updateGrowthIndicator('bookingGrowth', data.booking_growth);
        updateGrowthIndicator('revenueGrowth', data.revenue_growth);
    }
    
    function updateGrowthIndicator(elementId, value) {
        const element = document.getElementById(elementId);
        if (value === null || value === undefined) {
            element.textContent = '--';
            element.className = 'kpi-change';
        } else {
            const sign = value >= 0 ? '+' : '';
            element.textContent = sign + value.toFixed(1) + '%';
            element.className = 'kpi-change ' + (value >= 0 ? 'positive' : 'negative');
        }
    }
    
    // Load booking trends
    async function loadBookingTrends(startDate, endDate) {
        const response = await axios.get('/api/analytics/booking-trends', {
            params: { start_date: startDate, end_date: endDate }
        });
        
        const data = response.data;
        
        if (!bookingTrendsChart) {
            bookingTrendsChart = echarts.init(document.getElementById('bookingTrendsChart'));
        }
        
        const dates = data.map(item => item.date);
        const bookings = data.map(item => item.bookings);
        const confirmed = data.map(item => item.confirmed);
        const pending = data.map(item => item.pending);
        const cancelled = data.map(item => item.cancelled);
        
        const option = {
            tooltip: {
                trigger: 'axis'
            },
            legend: {
                data: ['Total', 'Confirmed', 'Pending', 'Cancelled']
            },
            xAxis: {
                type: 'category',
                data: dates
            },
            yAxis: {
                type: 'value'
            },
            series: [
                {
                    name: 'Total',
                    type: 'line',
                    data: bookings,
                    smooth: true
                },
                {
                    name: 'Confirmed',
                    type: 'line',
                    data: confirmed,
                    smooth: true,
                    areaStyle: { opacity: 0.3 }
                },
                {
                    name: 'Pending',
                    type: 'line',
                    data: pending,
                    smooth: true
                },
                {
                    name: 'Cancelled',
                    type: 'line',
                    data: cancelled,
                    smooth: true
                }
            ]
        };
        
        bookingTrendsChart.setOption(option);
    }
    
    // Load revenue chart
    async function loadRevenueChart(startDate, endDate) {
        const response = await axios.get('/api/analytics/booking-trends', {
            params: { start_date: startDate, end_date: endDate }
        });
        
        const data = response.data;
        
        if (!revenueChart) {
            revenueChart = echarts.init(document.getElementById('revenueChart'));
        }
        
        const dates = data.map(item => item.date);
        const revenue = data.map(item => revenue);
        
        const option = {
            tooltip: {
                trigger: 'axis',
                formatter: function(params) {
                    return params[0].name + '<br/>$' + params[0].value.toLocaleString();
                }
            },
            xAxis: {
                type: 'category',
                data: dates
            },
            yAxis: {
                type: 'value',
                axisLabel: {
                    formatter: '${value}'
                }
            },
            series: [{
                type: 'bar',
                data: revenue,
                itemStyle: {
                    color: '#3b82f6'
                }
            }]
        };
        
        revenueChart.setOption(option);
    }
    
    // Load demand forecast
    async function loadDemandForecast() {
        const response = await axios.get('/api/analytics/forecast/demand', {
            params: { days: 90 }
        });
        
        const data = response.data;
        
        if (!demandForecastChart) {
            demandForecastChart = echarts.init(document.getElementById('demandForecastChart'));
        }
        
        const predictions = data.predictions || [];
        const dates = predictions.map(p => p.ds);
        const values = predictions.map(p => p.yhat);
        const lower = predictions.map(p => p.yhat_lower);
        const upper = predictions.map(p => p.yhat_upper);
        
        const option = {
            tooltip: {
                trigger: 'axis'
            },
            legend: {
                data: ['Forecast', 'Lower Bound', 'Upper Bound']
            },
            xAxis: {
                type: 'category',
                data: dates
            },
            yAxis: {
                type: 'value'
            },
            series: [
                {
                    name: 'Forecast',
                    type: 'line',
                    data: values,
                    smooth: true,
                    lineStyle: { color: '#3b82f6' }
                },
                {
                    name: 'Lower Bound',
                    type: 'line',
                    data: lower,
                    smooth: true,
                    lineStyle: { type: 'dashed', color: '#10b981' }
                },
                {
                    name: 'Upper Bound',
                    type: 'line',
                    data: upper,
                    smooth: true,
                    lineStyle: { type: 'dashed', color: '#ef4444' },
                    areaStyle: { opacity: 0.1 }
                }
            ]
        };
        
        demandForecastChart.setOption(option);
    }
    
    // Load revenue forecast
    async function loadRevenueForecast() {
        const response = await axios.get('/api/analytics/forecast/revenue', {
            params: { period: 'monthly' }
        });
        
        const data = response.data;
        
        if (!revenueForecastChart) {
            revenueForecastChart = echarts.init(document.getElementById('revenueForecastChart'));
        }
        
        const predictions = data.predictions || [];
        const periods = predictions.map(p => p.period);
        const values = predictions.map(p => p.yhat);
        
        const option = {
            tooltip: {
                trigger: 'axis',
                formatter: function(params) {
                    return params[0].name + '<br/>$' + params[0].value.toLocaleString();
                }
            },
            xAxis: {
                type: 'category',
                data: periods
            },
            yAxis: {
                type: 'value',
                axisLabel: {
                    formatter: '${value}'
                }
            },
            series: [{
                type: 'bar',
                data: values,
                itemStyle: {
                    color: '#10b981'
                }
            }]
        };
        
        revenueForecastChart.setOption(option);
    }
    
    // Load category breakdown
    async function loadCategoryBreakdown(startDate, endDate) {
        const response = await axios.get('/api/analytics/categories/breakdown', {
            params: { start_date: startDate, end_date: endDate }
        });
        
        const data = response.data;
        
        if (!categoryChart) {
            categoryChart = echarts.init(document.getElementById('categoryChart'));
        }
        
        const categories = data.map(item => item.category);
        const bookings = data.map(item => item.bookings);
        
        const option = {
            tooltip: {
                trigger: 'item'
            },
            legend: {
                orient: 'vertical',
                left: 'left'
            },
            series: [{
                type: 'pie',
                radius: '50%',
                data: data.map(item => ({
                    value: item.bookings,
                    name: item.category
                })),
                emphasis: {
                    itemStyle: {
                        shadowBlur: 10,
                        shadowOffsetX: 0,
                        shadowColor: 'rgba(0, 0, 0, 0.5)'
                    }
                }
            }]
        };
        
        categoryChart.setOption(option);
    }
    
    // Load destination performance
    async function loadDestinationPerformance() {
        const response = await axios.get('/api/analytics/destinations/performance', {
            params: { days: 30 }
        });
        
        const data = response.data;
        
        if (!destinationChart) {
            destinationChart = echarts.init(document.getElementById('destinationChart'));
        }
        
        const destinations = data.map(item => item.name);
        const bookings = data.map(item => item.bookings);
        
        const option = {
            tooltip: {
                trigger: 'axis'
            },
            xAxis: {
                type: 'category',
                data: destinations,
                axisLabel: {
                    rotate: 45
                }
            },
            yAxis: {
                type: 'value'
            },
            series: [{
                type: 'bar',
                data: bookings,
                itemStyle: {
                    color: '#8b5cf6'
                }
            }]
        };
        
        destinationChart.setOption(option);
    }
    
    // Load geographic data
    async function loadGeographicData() {
        const response = await axios.get('/api/analytics/geographic');
        const data = response.data;
        
        if (!map) {
            map = new mapboxgl.Map({
                container: 'map',
                style: 'mapbox://styles/mapbox/light-v11',
                center: [0, 20],
                zoom: 1
            });
            
            map.addControl(new mapboxgl.NavigationControl());
        }
        
        // Add markers for destinations
        data.forEach(dest => {
            if (dest.latitude && dest.longitude) {
                const marker = new mapboxgl.Marker({
                    color: '#3b82f6',
                    scale: dest.booking_count / 10 + 0.5
                })
                .setLngLat([dest.longitude, dest.latitude])
                .setPopup(new mapboxgl.Popup({ offset: 25 })
                    .setHTML(`
                        <strong>${dest.destination ? dest.destination.name : 'Unknown'}</strong><br/>
                        Bookings: ${dest.booking_count}<br/>
                        Revenue: $${dest.total_revenue.toLocaleString()}
                    `))
                .addTo(map);
            }
        });
    }
    
    // Load insights
    async function loadInsights() {
        const response = await axios.get('/api/analytics/insights');
        const insights = response.data;
        
        const container = document.getElementById('insightsContainer');
        container.innerHTML = '';
        
        insights.forEach(insight => {
            const card = document.createElement('div');
            card.className = `insight-card ${insight.severity}`;
            
            const recommendations = insight.recommendations ? insight.recommendations.join('<br/>• ') : '';
            
            card.innerHTML = `
                <div class="flex justify-between items-start mb-2">
                    <h4 class="font-semibold text-gray-800">${insight.insight_text}</h4>
                    <span class="text-xs px-2 py-1 rounded-full ${getSeverityClass(insight.severity)}">${insight.severity}</span>
                </div>
                ${recommendations ? `<div class="text-sm text-gray-600 mt-2"><strong>Recommendations:</strong><br/>• ${recommendations}</div>` : ''}
                <div class="text-xs text-gray-400 mt-2">${new Date(insight.insight_date).toLocaleString()}</div>
            `;
            
            container.appendChild(card);
        });
    }
    
    function getSeverityClass(severity) {
        switch(severity) {
            case 'critical': return 'bg-red-100 text-red-800';
            case 'warning': return 'bg-yellow-100 text-yellow-800';
            default: return 'bg-blue-100 text-blue-800';
        }
    }
    
    // Load customer predictions
    async function loadCustomerPredictions(filter = 'all') {
        const params = {};
        if (filter === 'high_likelihood') params.likelihood = 'high';
        if (filter === 'high_churn') params.churn_risk = 'high';
        if (filter === 'high_value') params.high_value = true;
        
        const response = await axios.get('/api/analytics/customers/predictions', { params });
        const predictions = response.data;
        
        const tbody = document.getElementById('customerPredictionsBody');
        tbody.innerHTML = '';
        
        predictions.forEach(pred => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap">${pred.user ? pred.user.name : 'Unknown'}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: ${pred.booking_likelihood}%"></div>
                        </div>
                        <span>${pred.booking_likelihood.toFixed(1)}%</span>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                            <div class="bg-red-600 h-2 rounded-full" style="width: ${pred.churn_probability}%"></div>
                        </div>
                        <span>${pred.churn_probability.toFixed(1)}%</span>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">$${pred.predicted_lifetime_value.toLocaleString()}</td>
                <td class="px-6 py-4 whitespace-nowrap">${pred.predicted_next_purchase_days} days</td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Export data
    async function exportData(type) {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        const url = `/api/analytics/export/${type}?start_date=${startDate}&end_date=${endDate}`;
        window.open(url, '_blank');
    }
    
    // Show/hide loading
    function showLoading() {
        document.getElementById('loadingOverlay').style.display = 'flex';
    }
    
    function hideLoading() {
        document.getElementById('loadingOverlay').style.display = 'none';
    }
    
    // Event listeners
    document.getElementById('applyDateRange').addEventListener('click', loadDashboardData);
    
    document.getElementById('predictionFilter').addEventListener('change', function() {
        loadCustomerPredictions(this.value);
    });
    
    // WebSocket connection for real-time updates
    const channel = echo.private('analytics');
    
    channel.listen('AnalyticsUpdated', (e) => {
        console.log('Analytics updated:', e);
        loadDashboardData();
    });
    
    channel.listen('NewInsightGenerated', (e) => {
        console.log('New insight:', e);
        loadInsights();
    });
    
    // Initial load
    document.addEventListener('DOMContentLoaded', loadDashboardData);
    
    // Resize charts on window resize
    window.addEventListener('resize', () => {
        if (bookingTrendsChart) bookingTrendsChart.resize();
        if (revenueChart) revenueChart.resize();
        if (demandForecastChart) demandForecastChart.resize();
        if (revenueForecastChart) revenueForecastChart.resize();
        if (categoryChart) categoryChart.resize();
        if (destinationChart) destinationChart.resize();
    });
</script>
@endsection
