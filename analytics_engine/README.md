# Tourism Analytics Engine

A Python-based analytics engine for the tourism platform using Facebook Prophet for time series forecasting and machine learning for customer behavior prediction.

## Features

- **Demand Forecasting**: Predict booking volume for the next 30/60/90 days
- **Revenue Analytics**: Forecast monthly/quarterly/yearly revenue
- **Customer Behavior Prediction**: Lead scoring, churn prediction, lifetime value prediction
- **AI-Generated Insights**: Automated insights and recommendations
- **Geographic Analytics**: Destination performance and heatmap data
- **Real-time Caching**: Redis integration for fast dashboard performance

## Installation

1. Create a virtual environment:
```bash
python -m venv venv
source venv/bin/activate  # On Windows: venv\Scripts\activate
```

2. Install dependencies:
```bash
pip install -r requirements.txt
```

3. Configure environment variables:
```bash
cp .env.example .env
# Edit .env with your database and Redis credentials
```

## Usage

### Start the API server:
```bash
python main.py
```

The API will be available at `http://localhost:8001`

### API Endpoints

- `GET /` - API info
- `GET /health` - Health check
- `GET /api/analytics/metrics/today` - Today's metrics
- `GET /api/analytics/metrics/range?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD` - Date range metrics
- `POST /api/analytics/forecast/demand` - Demand forecast
- `POST /api/analytics/forecast/revenue` - Revenue forecast
- `GET /api/analytics/customers/predictions` - Customer predictions
- `GET /api/analytics/insights` - AI-generated insights
- `GET /api/analytics/geographic` - Geographic data
- `GET /api/analytics/packages/performance` - Package performance
- `GET /api/analytics/destinations/performance` - Destination performance
- `POST /api/analytics/retrain` - Retrain models

### Sync with Laravel

To sync analytics data with the Laravel application:

```bash
python laravel_sync.py
```

## Model Training

The models are trained automatically when forecasts are generated. To manually retrain:

```bash
curl -X POST http://localhost:8001/api/analytics/retrain
```

## Architecture

- **prediction_models.py**: Contains Prophet and ML models
- **analytics_generator.py**: Generates analytics data and insights
- **database.py**: Database connection and queries
- **main.py**: FastAPI application
- **laravel_sync.py**: Syncs data with Laravel

## Dependencies

- FastAPI - Web framework
- Prophet - Time series forecasting
- scikit-learn - Machine learning
- SQLAlchemy - Database ORM
- Redis - Caching
- Pandas - Data manipulation
