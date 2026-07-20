import requests
import json
from datetime import datetime
from typing import Dict, List
from database import execute_query
from analytics_generator import AnalyticsGenerator
import os
from dotenv import load_dotenv

load_dotenv()

LARAVEL_APP_URL = os.getenv('LARAVEL_APP_URL', 'http://localhost:8000')
LARAVEL_API_TOKEN = os.getenv('LARAVEL_API_TOKEN', '')

analytics_generator = AnalyticsGenerator()

class LaravelSync:
    """Sync analytics data with Laravel application"""
    
    def __init__(self):
        self.base_url = LARAVEL_APP_URL
        self.headers = {
            'Authorization': f'Bearer {LARAVEL_API_TOKEN}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    
    def sync_daily_metrics(self):
        """Sync daily metrics to Laravel"""
        metrics = analytics_generator.generate_daily_metrics()
        
        if metrics:
            response = requests.post(
                f"{self.base_url}/api/analytics/metrics",
                json=metrics,
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_demand_forecast(self, days: int = 90):
        """Sync demand forecast to Laravel"""
        forecast = analytics_generator.generate_demand_forecast(days=days)
        
        if forecast:
            response = requests.post(
                f"{self.base_url}/api/analytics/demand-forecast",
                json=forecast,
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_revenue_forecast(self, period: str = 'monthly'):
        """Sync revenue forecast to Laravel"""
        forecast = analytics_generator.generate_revenue_forecast(period=period)
        
        if forecast:
            response = requests.post(
                f"{self.base_url}/api/analytics/revenue-forecast",
                json=forecast,
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_customer_predictions(self):
        """Sync customer predictions to Laravel"""
        predictions = analytics_generator.generate_customer_predictions()
        
        if predictions:
            response = requests.post(
                f"{self.base_url}/api/analytics/customer-predictions",
                json={'predictions': predictions},
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_insights(self):
        """Sync insights to Laravel"""
        insights = analytics_generator.generate_insights()
        
        if insights:
            response = requests.post(
                f"{self.base_url}/api/analytics/insights",
                json={'insights': insights},
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_geographic_data(self):
        """Sync geographic data to Laravel"""
        geographic_data = analytics_generator.generate_geographic_data()
        
        if geographic_data:
            response = requests.post(
                f"{self.base_url}/api/analytics/geographic",
                json={'data': geographic_data},
                headers=self.headers
            )
            return response.json()
        
        return None
    
    def sync_all(self):
        """Sync all analytics data to Laravel"""
        results = {
            'daily_metrics': self.sync_daily_metrics(),
            'demand_forecast': self.sync_demand_forecast(),
            'revenue_forecast': self.sync_revenue_forecast(),
            'customer_predictions': self.sync_customer_predictions(),
            'insights': self.sync_insights(),
            'geographic_data': self.sync_geographic_data()
        }
        
        return results

if __name__ == "__main__":
    sync = LaravelSync()
    results = sync.sync_all()
    print("Sync results:", json.dumps(results, indent=2))
