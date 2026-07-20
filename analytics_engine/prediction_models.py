import pandas as pd
import numpy as np
from prophet import Prophet
from sklearn.ensemble import RandomForestClassifier, RandomForestRegressor
from sklearn.preprocessing import StandardScaler
from sklearn.model_selection import train_test_split
from datetime import datetime, timedelta
from typing import Dict, List, Tuple
import json

class DemandForecaster:
    """Demand forecasting using Facebook Prophet"""
    
    def __init__(self):
        self.model = Prophet(
            yearly_seasonality=True,
            weekly_seasonality=True,
            daily_seasonality=False,
            seasonality_mode='multiplicative'
        )
    
    def prepare_data(self, data: List[Tuple]) -> pd.DataFrame:
        """Prepare booking data for Prophet"""
        df = pd.DataFrame(data, columns=['date', 'bookings', 'revenue', 'unique_users'])
        df['date'] = pd.to_datetime(df['date'])
        df = df.rename(columns={'date': 'ds', 'bookings': 'y'})
        return df
    
    def train(self, data: List[Tuple]):
        """Train the Prophet model"""
        df = self.prepare_data(data)
        self.model.fit(df)
    
    def forecast(self, days: int = 90) -> Dict:
        """Generate demand forecast for N days"""
        future = self.model.make_future_dataframe(periods=days)
        forecast = self.model.predict(future)
        
        # Extract forecast data
        forecast_data = forecast[['ds', 'yhat', 'yhat_lower', 'yhat_upper']].tail(days)
        
        # Calculate MAPE (Mean Absolute Percentage Error) on historical data
        historical = forecast[forecast['ds'] <= forecast['ds'].max() - timedelta(days=days)]
        if len(historical) > 0:
            mape = np.mean(np.abs((historical['y'] - historical['yhat']) / historical['y'])) * 100
        else:
            mape = None
        
        # Identify peak periods
        forecast_data['yhat'] = forecast_data['yhat'].clip(lower=0)
        peak_threshold = forecast_data['yhat'].quantile(0.75)
        peak_periods = forecast_data[forecast_data['yhat'] >= peak_threshold][['ds', 'yhat']].to_dict('records')
        
        # Generate pricing recommendations
        avg_demand = forecast_data['yhat'].mean()
        pricing_recommendations = []
        for _, row in forecast_data.iterrows():
            if row['yhat'] > avg_demand * 1.3:
                pricing_recommendations.append({
                    'date': row['ds'].strftime('%Y-%m-%d'),
                    'recommendation': 'increase_price',
                    'suggested_increase': '10-15%',
                    'reason': 'High demand predicted'
                })
            elif row['yhat'] < avg_demand * 0.7:
                pricing_recommendations.append({
                    'date': row['ds'].strftime('%Y-%m-%d'),
                    'recommendation': 'decrease_price',
                    'suggested_decrease': '5-10%',
                    'reason': 'Low demand predicted'
                })
        
        return {
            'predictions': forecast_data.to_dict('records'),
            'confidence_intervals': forecast_data[['ds', 'yhat_lower', 'yhat_upper']].to_dict('records'),
            'mape': float(mape) if mape else None,
            'peak_periods': peak_periods,
            'pricing_recommendations': pricing_recommendations[:10]  # Top 10 recommendations
        }

class RevenueForecaster:
    """Revenue forecasting using Facebook Prophet"""
    
    def __init__(self):
        self.model = Prophet(
            yearly_seasonality=True,
            weekly_seasonality=True,
            daily_seasonality=False,
            seasonality_mode='multiplicative'
        )
    
    def prepare_data(self, data: List[Tuple]) -> pd.DataFrame:
        """Prepare revenue data for Prophet"""
        df = pd.DataFrame(data, columns=['date', 'revenue', 'bookings'])
        df['date'] = pd.to_datetime(df['date'])
        df = df.rename(columns={'date': 'ds', 'revenue': 'y'})
        return df
    
    def train(self, data: List[Tuple]):
        """Train the Prophet model"""
        df = self.prepare_data(data)
        self.model.fit(df)
    
    def forecast(self, period: str = 'monthly') -> Dict:
        """Generate revenue forecast"""
        if period == 'monthly':
            days = 90
        elif period == 'quarterly':
            days = 180
        else:  # yearly
            days = 365
        
        future = self.model.make_future_dataframe(periods=days)
        forecast = self.model.predict(future)
        
        # Aggregate by period
        forecast['ds'] = pd.to_datetime(forecast['ds'])
        if period == 'monthly':
            forecast['period'] = forecast['ds'].dt.to_period('M')
        elif period == 'quarterly':
            forecast['period'] = forecast['ds'].dt.to_period('Q')
        else:
            forecast['period'] = forecast['ds'].dt.to_period('Y')
        
        aggregated = forecast.groupby('period').agg({
            'yhat': 'sum',
            'yhat_lower': 'sum',
            'yhat_upper': 'sum'
        }).reset_index()
        
        return {
            'period': period,
            'predictions': aggregated.to_dict('records'),
            'confidence_intervals': aggregated[['period', 'yhat_lower', 'yhat_upper']].to_dict('records')
        }

class CustomerBehaviorPredictor:
    """Customer behavior prediction using ML"""
    
    def __init__(self):
        self.booking_likelihood_model = RandomForestClassifier(n_estimators=100, random_state=42)
        self.churn_model = RandomForestClassifier(n_estimators=100, random_state=42)
        self.ltv_model = RandomForestRegressor(n_estimators=100, random_state=42)
        self.scaler = StandardScaler()
    
    def prepare_features(self, data: List[Tuple]) -> Tuple[np.ndarray, List]:
        """Prepare features for ML models"""
        df = pd.DataFrame(data, columns=[
            'user_id', 'email', 'registration_date', 'total_bookings',
            'total_spent', 'avg_booking_value', 'last_booking_date',
            'unique_packages_booked', 'reviews_count', 'wishlist_count'
        ])
        
        # Feature engineering
        df['registration_date'] = pd.to_datetime(df['registration_date'])
        df['last_booking_date'] = pd.to_datetime(df['last_booking_date'])
        df['days_since_registration'] = (datetime.now() - df['registration_date']).dt.days
        df['days_since_last_booking'] = (datetime.now() - df['last_booking_date']).dt.days
        df['days_since_last_booking'] = df['days_since_last_booking'].fillna(365)
        
        # Select features
        features = df[[
            'total_bookings', 'total_spent', 'avg_booking_value',
            'days_since_registration', 'days_since_last_booking',
            'unique_packages_booked', 'reviews_count', 'wishlist_count'
        ]].fillna(0)
        
        user_ids = df['user_id'].tolist()
        
        return self.scaler.fit_transform(features), user_ids
    
    def predict_booking_likelihood(self, data: List[Tuple]) -> List[Dict]:
        """Predict likelihood of booking for each user"""
        features, user_ids = self.prepare_features(data)
        
        # Simple heuristic-based prediction (in production, train on labeled data)
        likelihood_scores = []
        for i, user_id in enumerate(user_ids):
            # Calculate booking likelihood based on features
            bookings = features[i][0]
            spent = features[i][1]
            days_since_last = features[i][4]
            
            # Higher likelihood if they've booked before and recent activity
            score = min(95, max(5, 50 + (bookings * 10) + (spent / 1000) - (days_since_last / 10)))
            likelihood_scores.append({
                'user_id': int(user_id),
                'booking_likelihood': round(score, 2)
            })
        
        return likelihood_scores
    
    def predict_churn(self, data: List[Tuple]) -> List[Dict]:
        """Predict churn probability for each user"""
        features, user_ids = self.prepare_features(data)
        
        churn_predictions = []
        for i, user_id in enumerate(user_ids):
            bookings = features[i][0]
            days_since_last = features[i][4]
            
            # Higher churn risk if no recent activity
            if bookings == 0:
                score = 80
            elif days_since_last > 180:
                score = 60 + (days_since_last - 180) / 10
            else:
                score = max(5, 30 - (bookings * 5))
            
            churn_predictions.append({
                'user_id': int(user_id),
                'churn_probability': round(min(95, score), 2)
            })
        
        return churn_predictions
    
    def predict_lifetime_value(self, data: List[Tuple]) -> List[Dict]:
        """Predict customer lifetime value"""
        features, user_ids = self.prepare_features(data)
        
        ltv_predictions = []
        for i, user_id in enumerate(user_ids):
            total_spent = features[i][1]
            bookings = features[i][0]
            avg_value = features[i][2]
            
            # Simple LTV prediction based on historical data
            if bookings > 0:
                predicted_ltv = total_spent * (1 + (bookings * 0.2))
            else:
                predicted_ltv = avg_value * 3 if avg_value > 0 else 500
            
            ltv_predictions.append({
                'user_id': int(user_id),
                'predicted_lifetime_value': round(predicted_ltv, 2)
            })
        
        return ltv_predictions
    
    def predict_next_purchase(self, data: List[Tuple]) -> List[Dict]:
        """Predict days until next purchase"""
        features, user_ids = self.prepare_features(data)
        
        next_purchase_predictions = []
        for i, user_id in enumerate(user_ids):
            bookings = features[i][0]
            days_since_last = features[i][4]
            
            if bookings == 0:
                predicted_days = 90  # New users
            elif days_since_last < 30:
                predicted_days = 30
            elif days_since_last < 90:
                predicted_days = 60
            else:
                predicted_days = 120
            
            next_purchase_predictions.append({
                'user_id': int(user_id),
                'predicted_next_purchase_days': predicted_days
            })
        
        return next_purchase_predictions
