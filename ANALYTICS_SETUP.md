# Analytics Dashboard Setup Guide

This guide will help you set up the AI-powered analytics dashboard for Admin and Vendors in the Tourism Platform.

## Overview

The analytics dashboard provides:
- **Demand Forecasting**: Predict booking volume for the next 30/60/90 days using Facebook Prophet
- **Revenue Analytics**: Forecast monthly/quarterly revenue with trend analysis
- **Customer Behavior Prediction**: Lead scoring, churn prediction, and lifetime value prediction
- **Real-time KPIs**: Bookings, revenue, conversion rate, and average order value
- **Interactive Charts**: Line, bar, pie charts using ECharts
- **Geographic Heatmap**: Destination performance visualization using Mapbox
- **AI-Generated Insights**: Automated insights and recommendations
- **Export Functionality**: PDF, Excel, and CSV exports
- **Date Range Selector**: Custom date ranges with period comparison

## Prerequisites

- PHP 8.1 or higher
- Python 3.8 or higher
- MySQL 5.7 or higher
- Redis server
- Node.js and npm (for frontend dependencies)
- Composer
- Mapbox Access Token (for geographic heatmap)

## Installation Steps

### 1. Database Setup

Run the analytics migrations:

```bash
php artisan migrate
```

This will create the following tables:
- `analytics_metrics` - Daily metrics storage
- `demand_forecasts` - Demand forecast results
- `customer_predictions` - Customer behavior predictions
- `revenue_forecasts` - Revenue forecast results
- `analytics_insights` - AI-generated insights
- `geographic_analytics` - Geographic data

### 2. Python Analytics Engine Setup

Navigate to the analytics engine directory:

```bash
cd analytics_engine
```

Create a virtual environment:

```bash
python -m venv venv
source venv/bin/activate  # On Windows: venv\Scripts\activate
```

Install Python dependencies:

```bash
pip install -r requirements.txt
```

Configure environment variables:

```bash
cp .env.example .env
```

Edit `.env` with your configuration:

```env
# Database Configuration
DB_HOST=localhost
DB_PORT=3306
DB_NAME=tourism_db
DB_USER=root
DB_PASSWORD=your_password

# Redis Configuration
REDIS_HOST=localhost
REDIS_PORT=6379
REDIS_PASSWORD=
REDIS_DB=0

# Laravel App URL
LARAVEL_APP_URL=http://localhost:8000

# OpenAI API (for insights generation - optional)
OPENAI_API_KEY=your_openai_key

# Model Configuration
MODEL_RETRAIN_HOURS=24
FORECAST_HORIZON_DAYS=90
```

### 3. Laravel Configuration

Add the following to your Laravel `.env` file:

```env
# Analytics Engine Configuration
ANALYTICS_ENGINE_URL=http://localhost:8001

# Mapbox Configuration (for geographic heatmap)
MAPBOX_ACCESS_TOKEN=your_mapbox_token

# Redis Configuration (if not already configured)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 4. Install Frontend Dependencies

The dashboard uses ECharts for visualizations and Flatpickr for date selection. These are loaded via CDN in the view, but if you prefer to install them locally:

```bash
npm install echarts flatpickr
```

### 5. Start the Analytics Engine

Start the Python analytics engine:

```bash
cd analytics_engine
python main.py
```

The engine will be available at `http://localhost:8001`

### 6. Configure Laravel Scheduler

Ensure your Laravel scheduler is running. Add the cron job to your server:

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler will automatically:
- Generate daily analytics at 1:00 AM
- Sync analytics from Python engine at 1:30 AM
- Retrain models weekly on Sundays at 2:00 AM

### 7. Configure WebSocket (Optional)

For real-time updates, configure Laravel Echo and Pusher/Laravel WebSockets:

Install Laravel WebSockets:

```bash
composer require pusher/laravel-websockets
```

Configure broadcasting in `config/broadcasting.php` and update your frontend to connect to WebSocket channels.

### 8. Generate Initial Analytics

Generate analytics for historical data:

```bash
# Generate analytics for the last 30 days
php artisan analytics:generate-daily

# Sync with Python engine
php artisan analytics:sync-from-engine
```

## Accessing the Dashboard

### Admin Dashboard
Navigate to: `http://your-domain.com/admin/analytics`

### Vendor Dashboard
Navigate to: `http://your-domain.com/vendor/analytics`

## Dashboard Features

### KPI Cards
- **Total Bookings**: Number of bookings in the selected period
- **Total Revenue**: Total revenue generated
- **Conversion Rate**: Percentage of visitors who booked
- **Average Order Value**: Average booking amount

### Charts
- **Booking Trends**: Line chart showing booking volume over time
- **Revenue Trends**: Bar chart showing revenue over time
- **Demand Forecast**: 90-day demand prediction with confidence intervals
- **Revenue Forecast**: Monthly revenue prediction
- **Category Breakdown**: Pie chart of bookings by category
- **Top Destinations**: Bar chart of best-performing destinations

### Geographic Heatmap
Interactive map showing booking distribution across destinations using Mapbox.

### AI Insights
Automated insights including:
- Booking trend analysis
- Revenue trend analysis
- Top performing packages
- Cancellation rate alerts
- Recommendations for improvement

### Customer Predictions
- **Booking Likelihood**: Probability of customer making a booking
- **Churn Risk**: Probability of customer leaving
- **Lifetime Value**: Predicted customer lifetime value
- **Next Purchase**: Predicted days until next purchase

### Export Options
- **Excel**: Export data as XLSX file
- **CSV**: Export data as CSV file
- **PDF**: Generate PDF report with summary and tables

### Date Range Selector
Select custom date ranges and compare with:
- Previous period
- Month over month
- Year over year

## API Endpoints

### Dashboard KPIs
```
GET /api/analytics/dashboard/kpis?start_date=2024-01-01&end_date=2024-01-31
```

### Booking Trends
```
GET /api/analytics/booking-trends?start_date=2024-01-01&end_date=2024-01-31
```

### Demand Forecast
```
GET /api/analytics/forecast/demand?days=90
```

### Revenue Forecast
```
GET /api/analytics/forecast/revenue?period=monthly
```

### Customer Predictions
```
GET /api/analytics/customers/predictions?likelihood=high
```

### Insights
```
GET /api/analytics/insights?severity=critical
```

### Geographic Data
```
GET /api/analytics/geographic
```

### Export
```
GET /api/analytics/export/excel?start_date=2024-01-01&end_date=2024-01-31
GET /api/analytics/export/csv?start_date=2024-01-01&end_date=2024-01-31
GET /api/analytics/export/pdf?start_date=2024-01-01&end_date=2024-01-31
```

## Manual Commands

### Generate Daily Analytics
```bash
php artisan analytics:generate-daily
php artisan analytics:generate-daily 2024-01-15  # For specific date
```

### Sync from Analytics Engine
```bash
php artisan analytics:sync-from-engine
```

### Retrain Models
```bash
php artisan analytics:retrain-models
```

## Troubleshooting

### Analytics Engine Not Responding
- Ensure the Python analytics engine is running on port 8001
- Check the `ANALYTICS_ENGINE_URL` in your Laravel `.env`
- Verify database credentials in analytics engine `.env`

### Charts Not Loading
- Check browser console for JavaScript errors
- Ensure ECharts CDN is accessible
- Verify API responses are returning data

### Geographic Heatmap Not Showing
- Verify Mapbox access token is set in `.env`
- Check that destinations have latitude/longitude data
- Ensure Mapbox GL JS is loaded correctly

### No Data Showing
- Run `php artisan analytics:generate-daily` to generate initial data
- Check that bookings exist in the database
- Verify date range includes data

### WebSocket Not Working
- Ensure Laravel WebSockets is configured
- Check broadcasting configuration
- Verify channel authentication

## Performance Optimization

### Redis Caching
The dashboard uses Redis caching with the following TTL:
- KPIs: 5 minutes
- Charts: 5 minutes
- Forecasts: 1 hour
- Customer predictions: 30 minutes
- Insights: 15 minutes
- Geographic data: 30 minutes

### Database Indexes
Ensure the following indexes exist for optimal performance:
- `analytics_metrics.date`
- `analytics_metrics.date` (unique)
- `demand_forecasts.forecast_date`
- `demand_forecasts.generated_at`
- `customer_predictions.user_id`
- `customer_predictions.booking_likelihood`
- `revenue_forecasts.forecast_date`
- `analytics_insights.insight_date`

## Security

### Authentication
- Dashboard routes require authentication
- Admin and Vendor roles only
- API endpoints use Sanctum tokens

### Rate Limiting
Consider implementing rate limiting for API endpoints to prevent abuse.

### Data Privacy
- Customer predictions contain sensitive data
- Ensure proper access controls
- Consider data retention policies

## Maintenance

### Regular Tasks
1. Monitor analytics engine health
2. Check Redis memory usage
3. Review forecast accuracy
4. Update models with new data
5. Clean up old analytics data

### Data Retention
Consider implementing data retention policies:
- Keep daily metrics: 2 years
- Keep forecasts: 1 year
- Keep insights: 6 months
- Keep customer predictions: 1 year

## Support

For issues or questions:
1. Check the logs in `storage/logs/laravel.log`
2. Check analytics engine logs
3. Review this documentation
4. Check the GitHub issues

## Future Enhancements

Potential improvements:
- Real-time streaming analytics
- Custom report builder
- Advanced segmentation
- Predictive inventory management
- Marketing campaign ROI tracking
- Social media integration
- Mobile app dashboard
