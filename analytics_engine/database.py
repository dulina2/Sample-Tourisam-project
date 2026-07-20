import os
from sqlalchemy import create_engine, text
from sqlalchemy.orm import sessionmaker, declarative_base
from dotenv import load_dotenv

load_dotenv()

DATABASE_URL = f"mysql+pymysql://{os.getenv('DB_USER')}:{os.getenv('DB_PASSWORD')}@{os.getenv('DB_HOST')}:{os.getenv('DB_PORT')}/{os.getenv('DB_NAME')}"

engine = create_engine(DATABASE_URL, pool_pre_ping=True)
SessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=engine)
Base = declarative_base()

def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()

def execute_query(query: str, params: dict = None):
    """Execute a raw SQL query and return results"""
    with engine.connect() as conn:
        result = conn.execute(text(query), params or {})
        return result.fetchall()

def get_booking_data(days: int = 365):
    """Get booking data for the last N days"""
    query = """
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as bookings,
            SUM(total_amount) as revenue,
            COUNT(DISTINCT user_id) as unique_users
        FROM bookings
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        AND status IN ('confirmed', 'completed')
        GROUP BY DATE(created_at)
        ORDER BY date
    """
    return execute_query(query, {'days': days})

def get_revenue_data(days: int = 365):
    """Get revenue data for the last N days"""
    query = """
        SELECT 
            DATE(created_at) as date,
            SUM(total_amount) as revenue,
            COUNT(*) as bookings
        FROM bookings
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        AND status IN ('confirmed', 'completed')
        GROUP BY DATE(created_at)
        ORDER BY date
    """
    return execute_query(query, {'days': days})

def get_package_performance(days: int = 90):
    """Get package performance data"""
    query = """
        SELECT 
            p.id,
            p.title,
            p.category_id,
            COUNT(b.id) as bookings,
            SUM(b.total_amount) as revenue,
            AVG(b.total_amount) as avg_booking_value
        FROM packages p
        LEFT JOIN bookings b ON p.id = b.package_id
        AND b.created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        AND b.status IN ('confirmed', 'completed')
        GROUP BY p.id, p.title, p.category_id
        ORDER BY bookings DESC
    """
    return execute_query(query, {'days': days})

def get_destination_performance(days: int = 90):
    """Get destination performance data"""
    query = """
        SELECT 
            d.id,
            d.name,
            d.latitude,
            d.longitude,
            COUNT(b.id) as bookings,
            SUM(b.total_amount) as revenue
        FROM destinations d
        LEFT JOIN packages p ON d.id = p.destination_id
        LEFT JOIN bookings b ON p.id = b.package_id
        AND b.created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        AND b.status IN ('confirmed', 'completed')
        GROUP BY d.id, d.name, d.latitude, d.longitude
        ORDER BY bookings DESC
    """
    return execute_query(query, {'days': days})

def get_customer_behavior_data():
    """Get customer behavior data for ML predictions"""
    query = """
        SELECT 
            u.id as user_id,
            u.email,
            u.created_at as registration_date,
            COUNT(b.id) as total_bookings,
            SUM(b.total_amount) as total_spent,
            AVG(b.total_amount) as avg_booking_value,
            MAX(b.created_at) as last_booking_date,
            COUNT(DISTINCT b.package_id) as unique_packages_booked,
            (SELECT COUNT(*) FROM reviews WHERE user_id = u.id) as reviews_count,
            (SELECT COUNT(*) FROM wishlists WHERE user_id = u.id) as wishlist_count
        FROM users u
        LEFT JOIN bookings b ON u.id = b.user_id
        AND b.status IN ('confirmed', 'completed')
        GROUP BY u.id, u.email, u.created_at
    """
    return execute_query(query)
