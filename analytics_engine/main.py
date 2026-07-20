from fastapi import FastAPI, HTTPException, BackgroundTasks
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Optional, List
from datetime import datetime, date
import redis
import json
import os
from dotenv import load_dotenv

from analytics_generator import AnalyticsGenerator
from database import get_booking_data, get_revenue_data, get_package_performance, get_destination_performance

load_dotenv()

app = FastAPI(title="Tourism Analytics Engine", version="1.0.0")

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Redis client
redis_client = redis.Redis(
    host=os.getenv('REDIS_HOST', 'localhost'),
    port=int(os.getenv('REDIS_PORT', 6379)),
    password=os.getenv('REDIS_PASSWORD'),
    db=int(os.getenv('REDIS_DB', 0)),
    decode_responses=True
)

analytics_generator = AnalyticsGenerator()

# Pydantic models
class ForecastRequest(BaseModel):
    days: int = 90
    period: Optional[str] = "monthly"

class DateRangeRequest(BaseModel):
    start_date: date
    end_date: date

class InsightResponse(BaseModel):
    insight_type: str
    insight_text: str
    metrics: dict
    impact_score: float
    severity: str
    recommendations: List[str]

@app.get("/")
async def root():
    return {"message": "Tourism Analytics Engine API", "version": "1.0.0"}

@app.get("/health")
async def health_check():
    try:
        redis_client.ping()
        return {"status": "healthy", "redis": "connected"}
    except Exception as e:
        raise HTTPException(status_code=503, detail=f"Service unhealthy: {str(e)}")

@app.get("/api/analytics/metrics/today")
async def get_today_metrics():
    """Get today's analytics metrics"""
    cache_key = "analytics:metrics:today"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    metrics = analytics_generator.generate_daily_metrics()
    if metrics:
        redis_client.setex(cache_key, 300, json.dumps(metrics))  # Cache for 5 minutes
        return metrics
    
    raise HTTPException(status_code=404, detail="No metrics available")

@app.get("/api/analytics/metrics/range")
async def get_metrics_range(start_date: date, end_date: date):
    """Get analytics metrics for a date range"""
    cache_key = f"analytics:metrics:range:{start_date}:{end_date}"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    # Generate metrics for each day in range
    metrics_list = []
    current_date = start_date
    while current_date <= end_date:
        metrics = analytics_generator.generate_daily_metrics(date=current_date)
        if metrics:
            metrics_list.append(metrics)
        current_date += timedelta(days=1)
    
    if metrics_list:
        redis_client.setex(cache_key, 600, json.dumps(metrics_list))  # Cache for 10 minutes
        return metrics_list
    
    raise HTTPException(status_code=404, detail="No metrics available for the specified range")

@app.post("/api/analytics/forecast/demand")
async def get_demand_forecast(request: ForecastRequest, background_tasks: BackgroundTasks):
    """Get demand forecast"""
    cache_key = f"analytics:forecast:demand:{request.days}"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    forecast = analytics_generator.generate_demand_forecast(days=request.days)
    if forecast:
        redis_client.setex(cache_key, 3600, json.dumps(forecast))  # Cache for 1 hour
        return forecast
    
    raise HTTPException(status_code=404, detail="Unable to generate forecast")

@app.post("/api/analytics/forecast/revenue")
async def get_revenue_forecast(request: ForecastRequest, background_tasks: BackgroundTasks):
    """Get revenue forecast"""
    cache_key = f"analytics:forecast:revenue:{request.period}"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    forecast = analytics_generator.generate_revenue_forecast(period=request.period)
    if forecast:
        redis_client.setex(cache_key, 3600, json.dumps(forecast))  # Cache for 1 hour
        return forecast
    
    raise HTTPException(status_code=404, detail="Unable to generate forecast")

@app.get("/api/analytics/customers/predictions")
async def get_customer_predictions():
    """Get customer behavior predictions"""
    cache_key = "analytics:customers:predictions"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    predictions = analytics_generator.generate_customer_predictions()
    if predictions:
        redis_client.setex(cache_key, 1800, json.dumps(predictions))  # Cache for 30 minutes
        return predictions
    
    raise HTTPException(status_code=404, detail="Unable to generate predictions")

@app.get("/api/analytics/insights")
async def get_insights():
    """Get AI-generated insights"""
    cache_key = "analytics:insights"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    insights = analytics_generator.generate_insights()
    if insights:
        redis_client.setex(cache_key, 900, json.dumps(insights))  # Cache for 15 minutes
        return insights
    
    raise HTTPException(status_code=404, detail="No insights available")

@app.get("/api/analytics/geographic")
async def get_geographic_data():
    """Get geographic analytics data"""
    cache_key = "analytics:geographic"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    geographic_data = analytics_generator.generate_geographic_data()
    if geographic_data:
        redis_client.setex(cache_key, 1800, json.dumps(geographic_data))  # Cache for 30 minutes
        return geographic_data
    
    raise HTTPException(status_code=404, detail="No geographic data available")

@app.get("/api/analytics/packages/performance")
async def get_package_performance(days: int = 30):
    """Get package performance data"""
    cache_key = f"analytics:packages:performance:{days}"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    package_data = get_package_performance(days=days)
    if package_data:
        result = [
            {
                'package_id': row[0],
                'title': row[1],
                'category_id': row[2],
                'bookings': row[3],
                'revenue': float(row[4] or 0),
                'avg_booking_value': float(row[5] or 0)
            }
            for row in package_data
        ]
        redis_client.setex(cache_key, 1800, json.dumps(result))  # Cache for 30 minutes
        return result
    
    raise HTTPException(status_code=404, detail="No package data available")

@app.get("/api/analytics/destinations/performance")
async def get_destination_performance(days: int = 30):
    """Get destination performance data"""
    cache_key = f"analytics:destinations:performance:{days}"
    cached_data = redis_client.get(cache_key)
    
    if cached_data:
        return json.loads(cached_data)
    
    dest_data = get_destination_performance(days=days)
    if dest_data:
        result = [
            {
                'destination_id': row[0],
                'name': row[1],
                'latitude': float(row[2]) if row[2] else 0,
                'longitude': float(row[3]) if row[3] else 0,
                'bookings': row[4],
                'revenue': float(row[5] or 0)
            }
            for row in dest_data
        ]
        redis_client.setex(cache_key, 1800, json.dumps(result))  # Cache for 30 minutes
        return result
    
    raise HTTPException(status_code=404, detail="No destination data available")

@app.post("/api/analytics/retrain")
async def retrain_models(background_tasks: BackgroundTasks):
    """Trigger model retraining"""
    def retrain_task():
        # This would retrain all models with fresh data
        booking_data = get_booking_data(days=365)
        revenue_data = get_revenue_data(days=365)
        
        if booking_data:
            analytics_generator.demand_forecaster.train(booking_data)
        
        if revenue_data:
            analytics_generator.revenue_forecaster.train(revenue_data)
        
        # Clear cache
        redis_client.delete("analytics:forecast:demand:*")
        redis_client.delete("analytics:forecast:revenue:*")
    
    background_tasks.add_task(retrain_task)
    return {"message": "Model retraining initiated"}

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
