from sqlalchemy import create_engine, Column, Integer, String, Float, DateTime, Text, Boolean, ForeignKey, JSON, Index, UniqueConstraint
from sqlalchemy.ext.declarative import declarative_base
from sqlalchemy.orm import sessionmaker, relationship
from datetime import datetime
import os
from dotenv import load_dotenv

load_dotenv()

DATABASE_URL = os.getenv("DATABASE_URL", "mysql+pymysql://root:password@localhost:3306/tourism_system")

engine = create_engine(DATABASE_URL, pool_pre_ping=True, pool_size=10, max_overflow=20)
SessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=engine)
Base = declarative_base()


def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()


# Database Models (mirroring Laravel structure)
class Package(Base):
    __tablename__ = "packages"
    
    id = Column(Integer, primary_key=True, index=True)
    vendor_id = Column(Integer, ForeignKey('users.id'), nullable=True)
    destination_id = Column(Integer, ForeignKey('destinations.id'), nullable=True)
    title = Column(String(255))
    slug = Column(String(255))
    description = Column(Text)
    highlights = Column(Text)
    price = Column(Float(10, 2))
    discount_price = Column(Float(10, 2), nullable=True)
    currency = Column(String(3), default='USD')
    duration_days = Column(Integer, default=1)
    duration_nights = Column(Integer, default=0)
    start_date = Column(DateTime, nullable=True)
    end_date = Column(DateTime, nullable=True)
    max_capacity = Column(Integer)
    min_participants = Column(Integer, default=1)
    status = Column(String(20), default='draft')
    featured = Column(Boolean, default=False)
    views_count = Column(Integer, default=0)
    bookings_count = Column(Integer, default=0)
    meta_data = Column(JSON, nullable=True)
    published_at = Column(DateTime, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    deleted_at = Column(DateTime, nullable=True)
    
    __table_args__ = (
        Index('idx_vendor_status', 'vendor_id', 'status'),
        Index('idx_start_date', 'start_date'),
        Index('idx_end_date', 'end_date'),
    )


class User(Base):
    __tablename__ = "users"
    
    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(255))
    email = Column(String(255), unique=True, index=True)
    role = Column(String(50))
    preferences = Column(JSON, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    deleted_at = Column(DateTime, nullable=True)


class Booking(Base):
    __tablename__ = "bookings"
    
    id = Column(Integer, primary_key=True, index=True)
    booking_reference = Column(String(50), unique=True, index=True)
    user_id = Column(Integer, ForeignKey('users.id'), index=True)
    package_id = Column(Integer, ForeignKey('packages.id'), index=True)
    travelers_count = Column(Integer)
    total_amount = Column(Float(10, 2))
    status = Column(String(20), default='pending', index=True)
    booking_date = Column(DateTime)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    deleted_at = Column(DateTime, nullable=True)
    
    __table_args__ = (
        Index('idx_user_id', 'user_id'),
        Index('idx_package_id', 'package_id'),
        Index('idx_status', 'status'),
    )


class UserRecommendation(Base):
    __tablename__ = "user_recommendations"
    
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey('users.id'), index=True)
    package_id = Column(Integer, ForeignKey('packages.id'), index=True)
    algorithm = Column(String(50), default='hybrid')
    score = Column(Float(5, 4), default=0)
    reason = Column(Text, nullable=True)
    metadata = Column(JSON, nullable=True)
    is_clicked = Column(Boolean, default=False)
    is_booked = Column(Boolean, default=False)
    clicked_at = Column(DateTime, nullable=True)
    booked_at = Column(DateTime, nullable=True)
    expires_at = Column(DateTime, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    
    __table_args__ = (
        Index('idx_user_score', 'user_id', 'score'),
        Index('idx_user_algorithm', 'user_id', 'algorithm'),
        Index('idx_package_score', 'package_id', 'score'),
        Index('idx_expires_at', 'expires_at'),
        Index('idx_created_at', 'created_at'),
    )


class PackageSimilarity(Base):
    __tablename__ = "package_similarity"
    
    id = Column(Integer, primary_key=True, index=True)
    package_id_1 = Column(Integer, ForeignKey('packages.id'))
    package_id_2 = Column(Integer, ForeignKey('packages.id'))
    algorithm = Column(String(50), default='content_based')
    similarity_score = Column(Float(5, 4), default=0)
    factors = Column(JSON, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)
    
    __table_args__ = (
        UniqueConstraint('package_id_1', 'package_id_2', 'algorithm', name='unique_package_pair'),
        Index('idx_package1_score', 'package_id_1', 'similarity_score'),
        Index('idx_package2_score', 'package_id_2', 'similarity_score'),
        Index('idx_algorithm', 'algorithm'),
    )


class UserPreference(Base):
    __tablename__ = "user_preferences"
    
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey('users.id'), unique=True)
    preferred_destinations = Column(JSON, nullable=True)
    preferred_activities = Column(JSON, nullable=True)
    min_price = Column(Float(10, 2), nullable=True)
    max_price = Column(Float(10, 2), nullable=True)
    min_duration = Column(Integer, nullable=True)
    max_duration = Column(Integer, nullable=True)
    travel_style = Column(String(50), nullable=True)
    group_type = Column(String(50), nullable=True)
    natural_language_preferences = Column(JSON, nullable=True)
    preference_vector = Column(JSON, nullable=True)
    last_calculated_at = Column(DateTime, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    updated_at = Column(DateTime, default=datetime.utcnow, onupdate=datetime.utcnow)


class RecommendationLog(Base):
    __tablename__ = "recommendation_logs"
    
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey('users.id'), nullable=True)
    algorithm = Column(String(50))
    request_type = Column(String(50))
    request_context = Column(JSON, nullable=True)
    recommendations_count = Column(Integer, default=0)
    avg_score = Column(Float(5, 4), nullable=True)
    clicks_count = Column(Integer, default=0)
    bookings_count = Column(Integer, default=0)
    click_through_rate = Column(Float(5, 4), nullable=True)
    conversion_rate = Column(Float(5, 4), nullable=True)
    generation_time_ms = Column(Integer, default=0)
    ab_test_group = Column(String(50), nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)
    
    __table_args__ = (
        Index('idx_algorithm_created', 'algorithm', 'created_at'),
        Index('idx_request_type_created', 'request_type', 'created_at'),
        Index('idx_ab_test_group', 'ab_test_group'),
        Index('idx_created_at', 'created_at'),
    )
