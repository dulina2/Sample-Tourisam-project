import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from typing import Dict, List
from database import get_booking_data, get_revenue_data, get_package_performance, get_destination_performance, get_customer_behavior_data
from prediction_models import DemandForecaster, RevenueForecaster, CustomerBehaviorPredictor

class AnalyticsGenerator:
    """Generate analytics data for the dashboard"""
    
    def __init__(self):
        self.demand_forecaster = DemandForecaster()
        self.revenue_forecaster = RevenueForecaster()
        self.customer_predictor = CustomerBehaviorPredictor()
    
    def generate_daily_metrics(self, date: str = None) -> Dict:
        """Generate daily analytics metrics"""
        if date is None:
            date = datetime.now().date()
        
        # Get booking data for the day
        query = """
            SELECT 
                COUNT(*) as total_bookings,
                SUM(total_amount) as total_revenue,
                COUNT(DISTINCT user_id) as unique_visitors,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings
            FROM bookings
            WHERE DATE(created_at) = :date
        """
        from database import execute_query
        result = execute_query(query, {'date': date})
        
        if result and result[0]:
            row = result[0]
            metrics = {
                'date': date,
                'total_bookings': row[0] or 0,
                'total_revenue': float(row[1] or 0),
                'unique_visitors': row[2] or 0,
                'confirmed_bookings': row[3] or 0,
                'pending_bookings': row[4] or 0,
                'cancelled_bookings': row[5] or 0,
                'completed_bookings': row[6] or 0,
            }
            
            # Calculate derived metrics
            metrics['conversion_count'] = metrics['confirmed_bookings']
            metrics['conversion_rate'] = round((metrics['conversion_count'] / metrics['unique_visitors'] * 100) if metrics['unique_visitors'] > 0 else 0, 2)
            metrics['avg_order_value'] = round((metrics['total_revenue'] / metrics['total_bookings']) if metrics['total_bookings'] > 0 else 0, 2)
            
            # Get metrics by category
            category_query = """
                SELECT 
                    c.name as category,
                    COUNT(b.id) as bookings,
                    SUM(b.total_amount) as revenue
                FROM bookings b
                JOIN packages p ON b.package_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE DATE(b.created_at) = :date
                AND b.status IN ('confirmed', 'completed')
                GROUP BY c.name
            """
            category_data = execute_query(category_query, {'date': date})
            metrics['metrics_by_category'] = [
                {'category': row[0], 'bookings': row[1], 'revenue': float(row[2] or 0)}
                for row in category_data
            ] if category_data else []
            
            # Get metrics by destination
            dest_query = """
                SELECT 
                    d.name as destination,
                    COUNT(b.id) as bookings,
                    SUM(b.total_amount) as revenue
                FROM bookings b
                JOIN packages p ON b.package_id = p.id
                JOIN destinations d ON p.destination_id = d.id
                WHERE DATE(b.created_at) = :date
                AND b.status IN ('confirmed', 'completed')
                GROUP BY d.name
            """
            dest_data = execute_query(dest_query, {'date': date})
            metrics['metrics_by_destination'] = [
                {'destination': row[0], 'bookings': row[1], 'revenue': float(row[2] or 0)}
                for row in dest_data
            ] if dest_data else []
            
            return metrics
        
        return None
    
    def generate_demand_forecast(self, days: int = 90) -> Dict:
        """Generate demand forecast"""
        # Get historical data
        booking_data = get_booking_data(days=365)
        
        if booking_data:
            # Train model
            self.demand_forecaster.train(booking_data)
            
            # Generate forecast
            forecast = self.demand_forecaster.forecast(days=days)
            
            return {
                'forecast_date': datetime.now().date(),
                'forecast_days': days,
                **forecast
            }
        
        return None
    
    def generate_revenue_forecast(self, period: str = 'monthly') -> Dict:
        """Generate revenue forecast"""
        # Get historical data
        revenue_data = get_revenue_data(days=365)
        
        if revenue_data:
            # Train model
            self.revenue_forecaster.train(revenue_data)
            
            # Generate forecast
            forecast = self.revenue_forecaster.forecast(period=period)
            
            return {
                'forecast_date': datetime.now().date(),
                'period': period,
                **forecast
            }
        
        return None
    
    def generate_customer_predictions(self) -> List[Dict]:
        """Generate customer behavior predictions"""
        # Get customer data
        customer_data = get_customer_behavior_data()
        
        if customer_data:
            # Generate predictions
            booking_likelihood = self.customer_predictor.predict_booking_likelihood(customer_data)
            churn_predictions = self.customer_predictor.predict_churn(customer_data)
            ltv_predictions = self.customer_predictor.predict_lifetime_value(customer_data)
            next_purchase = self.customer_predictor.predict_next_purchase(customer_data)
            
            # Combine predictions
            combined_predictions = {}
            for pred in booking_likelihood:
                user_id = pred['user_id']
                combined_predictions[user_id] = {
                    'user_id': user_id,
                    'booking_likelihood': pred['booking_likelihood'],
                    'churn_probability': 0,
                    'predicted_lifetime_value': 0,
                    'predicted_next_purchase_days': 0
                }
            
            for pred in churn_predictions:
                user_id = pred['user_id']
                if user_id in combined_predictions:
                    combined_predictions[user_id]['churn_probability'] = pred['churn_probability']
            
            for pred in ltv_predictions:
                user_id = pred['user_id']
                if user_id in combined_predictions:
                    combined_predictions[user_id]['predicted_lifetime_value'] = pred['predicted_lifetime_value']
            
            for pred in next_purchase:
                user_id = pred['user_id']
                if user_id in combined_predictions:
                    combined_predictions[user_id]['predicted_next_purchase_days'] = pred['predicted_next_purchase_days']
            
            return list(combined_predictions.values())
        
        return []
    
    def generate_insights(self) -> List[Dict]:
        """Generate AI-powered insights"""
        insights = []
        
        # Get recent metrics
        recent_metrics = self.generate_daily_metrics()
        if not recent_metrics:
            return insights
        
        # Get comparison with previous period
        prev_date = (datetime.now() - timedelta(days=7)).date()
        prev_metrics = self.generate_daily_metrics(date=prev_date)
        
        if prev_metrics:
            # Booking trend insight
            booking_change = recent_metrics['total_bookings'] - prev_metrics['total_bookings']
            if booking_change > 0:
                change_pct = round((booking_change / prev_metrics['total_bookings']) * 100, 1)
                insights.append({
                    'insight_type': 'booking_trend',
                    'insight_text': f'Bookings increased by {change_pct}% compared to last week',
                    'metrics': {'current': recent_metrics['total_bookings'], 'previous': prev_metrics['total_bookings']},
                    'impact_score': min(100, change_pct),
                    'severity': 'info' if change_pct < 20 else 'warning',
                    'recommendations': ['Consider increasing inventory for popular packages']
                })
            elif booking_change < 0:
                change_pct = round((abs(booking_change) / prev_metrics['total_bookings']) * 100, 1)
                insights.append({
                    'insight_type': 'booking_trend',
                    'insight_text': f'Bookings decreased by {change_pct}% compared to last week',
                    'metrics': {'current': recent_metrics['total_bookings'], 'previous': prev_metrics['total_bookings']},
                    'impact_score': min(100, change_pct),
                    'severity': 'warning' if change_pct > 10 else 'info',
                    'recommendations': ['Review pricing strategy', 'Run promotional campaigns']
                })
            
            # Revenue trend insight
            revenue_change = recent_metrics['total_revenue'] - prev_metrics['total_revenue']
            if revenue_change > 0:
                change_pct = round((revenue_change / prev_metrics['total_revenue']) * 100, 1) if prev_metrics['total_revenue'] > 0 else 0
                insights.append({
                    'insight_type': 'revenue_trend',
                    'insight_text': f'Revenue increased by {change_pct}% compared to last week',
                    'metrics': {'current': float(recent_metrics['total_revenue']), 'previous': float(prev_metrics['total_revenue'])},
                    'impact_score': min(100, change_pct),
                    'severity': 'info',
                    'recommendations': ['Maintain current pricing strategy']
                })
        
        # Package performance insight
        package_data = get_package_performance(days=30)
        if package_data and len(package_data) > 0:
            top_package = package_data[0]
            insights.append({
                'insight_type': 'top_performer',
                'insight_text': f'Top performing package: {top_package[1]} with {top_package[3]} bookings',
                'metrics': {'package_id': top_package[0], 'bookings': top_package[3], 'revenue': float(top_package[4] or 0)},
                'impact_score': 75,
                'severity': 'info',
                'recommendations': ['Increase marketing for this package', 'Consider creating similar packages']
            })
        
        # Cancellation rate insight
        if recent_metrics['total_bookings'] > 0:
            cancellation_rate = (recent_metrics['cancelled_bookings'] / recent_metrics['total_bookings']) * 100
            if cancellation_rate > 10:
                insights.append({
                    'insight_type': 'cancellation_rate',
                    'insight_text': f'High cancellation rate detected: {round(cancellation_rate, 1)}%',
                    'metrics': {'cancellation_rate': round(cancellation_rate, 1)},
                    'impact_score': 80,
                    'severity': 'critical',
                    'recommendations': ['Review cancellation policies', 'Improve package descriptions', 'Enhance customer support']
                })
        
        return insights
    
    def generate_geographic_data(self) -> List[Dict]:
        """Generate geographic analytics data"""
        dest_data = get_destination_performance(days=30)
        
        geographic_data = []
        if dest_data:
            for row in dest_data:
                geographic_data.append({
                    'destination_id': row[0],
                    'name': row[1],
                    'latitude': float(row[2]) if row[2] else 0,
                    'longitude': float(row[3]) if row[3] else 0,
                    'booking_count': row[4] or 0,
                    'total_revenue': float(row[5] or 0),
                    'avg_booking_value': round(float(row[5] or 0) / row[4], 2) if row[4] > 0 else 0,
                    'analytics_date': datetime.now().date()
                })
        
        return geographic_data
