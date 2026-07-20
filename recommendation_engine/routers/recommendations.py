from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from typing import List, Optional
from database import get_db, Package, User, UserRecommendation, RecommendationLog
from algorithms import HybridRecommender
from datetime import datetime, timedelta
import logging

logger = logging.getLogger(__name__)

router = APIRouter()
recommender = HybridRecommender()


@router.get("/user/{user_id}")
async def get_user_recommendations(
    user_id: int,
    algorithm: str = Query("hybrid", description="Algorithm to use: content_based, collaborative, hybrid"),
    limit: int = Query(10, ge=1, le=50, description="Number of recommendations"),
    request_type: str = Query("homepage", description="Request type for logging"),
    db: Session = Depends(get_db)
):
    """Get personalized recommendations for a user"""
    start_time = datetime.now()
    
    # Validate user exists
    user = db.query(User).filter(User.id == user_id).first()
    if not user:
        raise HTTPException(status_code=404, detail="User not found")
    
    # Generate recommendations
    try:
        recommendations = recommender.recommend(user_id, db, algorithm, limit)
    except Exception as e:
        logger.error(f"Error generating recommendations: {e}")
        raise HTTPException(status_code=500, detail="Error generating recommendations")
    
    # Calculate average score
    avg_score = sum(r['score'] for r in recommendations) / len(recommendations) if recommendations else 0
    
    # Store in database
    for rec in recommendations:
        db_rec = UserRecommendation(
            user_id=user_id,
            package_id=rec['package_id'],
            algorithm=algorithm,
            score=rec['score'],
            reason=rec['reason'],
            metadata={
                'algorithms': rec['algorithms'],
                'request_type': request_type
            },
            expires_at=datetime.utcnow() + timedelta(hours=24)
        )
        db.add(db_rec)
    
    # Log the request
    generation_time = int((datetime.now() - start_time).total_seconds() * 1000)
    log_entry = RecommendationLog(
        user_id=user_id,
        algorithm=algorithm,
        request_type=request_type,
        recommendations_count=len(recommendations),
        avg_score=avg_score,
        generation_time_ms=generation_time
    )
    db.add(log_entry)
    
    db.commit()
    
    # Format response
    response = {
        "user_id": user_id,
        "algorithm": algorithm,
        "count": len(recommendations),
        "avg_score": round(avg_score, 4),
        "generation_time_ms": generation_time,
        "recommendations": [
            {
                "package_id": r['package_id'],
                "title": r['package'].title,
                "price": r['package'].price,
                "destination_id": r['package'].destination_id,
                "duration_days": r['package'].duration_days,
                "duration_nights": r['package'].duration_nights,
                "score": round(r['score'], 4),
                "reason": r['reason'],
                "algorithms": r['algorithms']
            }
            for r in recommendations
        ]
    }
    
    return response


@router.get("/package/{package_id}/similar")
async def get_similar_packages(
    package_id: int,
    limit: int = Query(10, ge=1, le=50),
    db: Session = Depends(get_db)
):
    """Get packages similar to a given package"""
    # Validate package exists
    package = db.query(Package).filter(Package.id == package_id).first()
    if not package:
        raise HTTPException(status_code=404, detail="Package not found")
    
    # Get similar packages
    try:
        similar = recommender.get_similar_packages(package_id, db, limit)
    except Exception as e:
        logger.error(f"Error getting similar packages: {e}")
        raise HTTPException(status_code=500, detail="Error getting similar packages")
    
    return {
        "package_id": package_id,
        "package_title": package.title,
        "count": len(similar),
        "similar_packages": [
            {
                "package_id": s['package_id'],
                "title": s['package'].title,
                "price": s['package'].price,
                "destination_id": s['package'].destination_id,
                "score": round(s['score'], 4),
                "method": s['method']
            }
            for s in similar
        ]
    }


@router.get("/trending")
async def get_trending_packages(
    limit: int = Query(10, ge=1, le=50),
    db: Session = Depends(get_db)
):
    """Get trending packages based on recent bookings and views"""
    from algorithms import ContentBasedFiltering
    
    content_based = ContentBasedFiltering()
    trending = content_based.get_popular_packages(db, limit)
    
    return {
        "count": len(trending),
        "trending_packages": [
            {
                "package_id": pkg.id,
                "title": pkg.title,
                "price": pkg.price,
                "destination_id": pkg.destination_id,
                "bookings_count": pkg.bookings_count,
                "views_count": pkg.views_count,
                "score": round(score, 4)
            }
            for pkg, score, _ in trending
        ]
    }


@router.post("/user/{user_id}/click")
async def track_recommendation_click(
    user_id: int,
    package_id: int,
    db: Session = Depends(get_db)
):
    """Track when a user clicks on a recommendation"""
    recommendation = db.query(UserRecommendation).filter(
        UserRecommendation.user_id == user_id,
        UserRecommendation.package_id == package_id,
        UserRecommendation.is_clicked == False
    ).first()
    
    if recommendation:
        recommendation.is_clicked = True
        recommendation.clicked_at = datetime.utcnow()
        db.commit()
    
    return {"status": "recorded"}


@router.post("/user/{user_id}/book")
async def track_recommendation_booking(
    user_id: int,
    package_id: int,
    db: Session = Depends(get_db)
):
    """Track when a user books a recommended package"""
    recommendation = db.query(UserRecommendation).filter(
        UserRecommendation.user_id == user_id,
        UserRecommendation.package_id == package_id
    ).first()
    
    if recommendation:
        recommendation.is_booked = True
        recommendation.booked_at = datetime.utcnow()
        if not recommendation.is_clicked:
            recommendation.is_clicked = True
            recommendation.clicked_at = datetime.utcnow()
        db.commit()
    
    return {"status": "recorded"}


@router.get("/user/{user_id}/preferences")
async def get_user_preferences(
    user_id: int,
    db: Session = Depends(get_db)
):
    """Get user's preference profile"""
    from database import UserPreference
    
    user_pref = db.query(UserPreference).filter(UserPreference.user_id == user_id).first()
    
    if not user_pref:
        return {
            "user_id": user_id,
            "preferences": None,
            "message": "No preferences set"
        }
    
    return {
        "user_id": user_id,
        "preferences": {
            "preferred_destinations": user_pref.preferred_destinations,
            "preferred_activities": user_pref.preferred_activities,
            "min_price": user_pref.min_price,
            "max_price": user_pref.max_price,
            "min_duration": user_pref.min_duration,
            "max_duration": user_pref.max_duration,
            "travel_style": user_pref.travel_style,
            "group_type": user_pref.group_type,
            "natural_language_preferences": user_pref.natural_language_preferences
        },
        "last_calculated_at": user_pref.last_calculated_at
    }


@router.post("/user/{user_id}/preferences")
async def update_user_preferences(
    user_id: int,
    preferences: dict,
    db: Session = Depends(get_db)
):
    """Update user preferences"""
    from database import UserPreference
    
    user_pref = db.query(UserPreference).filter(UserPreference.user_id == user_id).first()
    
    if not user_pref:
        user_pref = UserPreference(user_id=user_id)
        db.add(user_pref)
    
    # Update fields if provided
    if 'preferred_destinations' in preferences:
        user_pref.preferred_destinations = preferences['preferred_destinations']
    if 'preferred_activities' in preferences:
        user_pref.preferred_activities = preferences['preferred_activities']
    if 'min_price' in preferences:
        user_pref.min_price = preferences['min_price']
    if 'max_price' in preferences:
        user_pref.max_price = preferences['max_price']
    if 'min_duration' in preferences:
        user_pref.min_duration = preferences['min_duration']
    if 'max_duration' in preferences:
        user_pref.max_duration = preferences['max_duration']
    if 'travel_style' in preferences:
        user_pref.travel_style = preferences['travel_style']
    if 'group_type' in preferences:
        user_pref.group_type = preferences['group_type']
    if 'natural_language_preferences' in preferences:
        user_pref.natural_language_preferences = preferences['natural_language_preferences']
    
    user_pref.last_calculated_at = datetime.utcnow()
    db.commit()
    
    return {"status": "updated", "user_id": user_id}


@router.post("/user/{user_id}/preferences/natural")
async def extract_preferences_from_text(
    user_id: int,
    text: str,
    db: Session = Depends(get_db)
):
    """Extract structured preferences from natural language using OpenAI"""
    from algorithms import OpenAIEnhancer
    
    openai = OpenAIEnhancer()
    extracted_prefs = openai.understand_preferences(text)
    
    if extracted_prefs:
        # Update user preferences
        from database import UserPreference
        
        user_pref = db.query(UserPreference).filter(UserPreference.user_id == user_id).first()
        if not user_pref:
            user_pref = UserPreference(user_id=user_id)
            db.add(user_pref)
        
        # Update with extracted preferences
        if 'preferred_destinations' in extracted_prefs:
            user_pref.preferred_destinations = extracted_prefs['preferred_destinations']
        if 'preferred_activities' in extracted_prefs:
            user_pref.preferred_activities = extracted_prefs['preferred_activities']
        if 'travel_style' in extracted_prefs:
            user_pref.travel_style = extracted_prefs['travel_style']
        if 'group_type' in extracted_prefs:
            user_pref.group_type = extracted_prefs['group_type']
        if 'min_price' in extracted_prefs:
            user_pref.min_price = extracted_prefs['min_price']
        if 'max_price' in extracted_prefs:
            user_pref.max_price = extracted_prefs['max_price']
        
        user_pref.natural_language_preferences = user_pref.natural_language_preferences or {}
        user_pref.natural_language_preferences['latest_input'] = text
        user_pref.last_calculated_at = datetime.utcnow()
        
        db.commit()
    
    return {
        "user_id": user_id,
        "extracted_preferences": extracted_prefs,
        "original_text": text
    }
