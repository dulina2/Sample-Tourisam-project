from fastapi import APIRouter, Depends, BackgroundTasks, HTTPException
from sqlalchemy.orm import Session
from database import get_db, User, Package, UserRecommendation, PackageSimilarity, UserPreference
from algorithms import HybridRecommender, ContentBasedFiltering, CollaborativeFiltering
from datetime import datetime, timedelta
import logging
from typing import Optional

logger = logging.getLogger(__name__)

router = APIRouter()
recommender = HybridRecommender()
content_based = ContentBasedFiltering()
collaborative = CollaborativeFiltering()


@router.post("/generate-all")
async def generate_all_recommendations(
    background_tasks: BackgroundTasks,
    algorithm: str = "hybrid",
    limit: int = 10,
    db: Session = Depends(get_db)
):
    """Generate recommendations for all users (background task)"""
    # Get all users
    users = db.query(User).filter(User.deleted_at.is_(None)).all()
    
    total_users = len(users)
    if total_users == 0:
        return {"status": "no_users", "message": "No users found"}
    
    # Add background task
    background_tasks.add_task(
        process_all_users,
        [u.id for u in users],
        algorithm,
        limit
    )
    
    return {
        "status": "started",
        "total_users": total_users,
        "algorithm": algorithm,
        "message": "Batch recommendation generation started"
    }


@router.post("/calculate-similarities")
async def calculate_all_package_similarities(
    background_tasks: BackgroundTasks,
    db: Session = Depends(get_db)
):
    """Calculate similarity scores for all package pairs"""
    packages = db.query(Package).filter(
        Package.status == 'published',
        Package.deleted_at.is_(None)
    ).all()
    
    total_packages = len(packages)
    if total_packages < 2:
        return {"status": "insufficient_packages", "message": "Need at least 2 packages"}
    
    background_tasks.add_task(
        process_package_similarities,
        [p.id for p in packages]
    )
    
    return {
        "status": "started",
        "total_packages": total_packages,
        "message": "Package similarity calculation started"
    }


@router.post("/calculate-user-preferences")
async def calculate_all_user_preferences(
    background_tasks: BackgroundTasks,
    db: Session = Depends(get_db)
):
    """Calculate preference vectors for all users"""
    users = db.query(User).filter(User.deleted_at.is_(None)).all()
    
    total_users = len(users)
    if total_users == 0:
        return {"status": "no_users", "message": "No users found"}
    
    background_tasks.add_task(
        process_user_preferences,
        [u.id for u in users]
    )
    
    return {
        "status": "started",
        "total_users": total_users,
        "message": "User preference calculation started"
    }


@router.post("/cleanup-expired")
async def cleanup_expired_recommendations(db: Session = Depends(get_db)):
    """Remove expired recommendations"""
    cutoff_date = datetime.utcnow()
    
    deleted = db.query(UserRecommendation).filter(
        UserRecommendation.expires_at < cutoff_date
    ).delete()
    
    db.commit()
    
    return {
        "status": "completed",
        "deleted_count": deleted,
        "cutoff_date": cutoff_date.isoformat()
    }


@router.get("/status")
async def get_batch_status(db: Session = Depends(get_db)):
    """Get statistics about current recommendation state"""
    total_recommendations = db.query(UserRecommendation).count()
    active_recommendations = db.query(UserRecommendation).filter(
        UserRecommendation.expires_at > datetime.utcnow()
    ).count()
    
    total_similarities = db.query(PackageSimilarity).count()
    total_preferences = db.query(UserPreference).count()
    
    # Calculate click-through rate
    total_recs = db.query(UserRecommendation).count()
    clicked_recs = db.query(UserRecommendation).filter(
        UserRecommendation.is_clicked == True
    ).count()
    ctr = clicked_recs / total_recs if total_recs > 0 else 0
    
    # Calculate conversion rate
    booked_recs = db.query(UserRecommendation).filter(
        UserRecommendation.is_booked == True
    ).count()
    conversion_rate = booked_recs / total_recs if total_recs > 0 else 0
    
    return {
        "recommendations": {
            "total": total_recommendations,
            "active": active_recommendations,
            "expired": total_recommendations - active_recommendations
        },
        "similarities": {
            "total": total_similarities
        },
        "preferences": {
            "total": total_preferences
        },
        "performance": {
            "click_through_rate": round(ctr, 4),
            "conversion_rate": round(conversion_rate, 4)
        }
    }


# Background task functions
def process_all_users(user_ids: list, algorithm: str, limit: int):
    """Process recommendations for all users"""
    from database import SessionLocal
    
    db = SessionLocal()
    try:
        processed = 0
        errors = 0
        
        for user_id in user_ids:
            try:
                # Clear old recommendations for this user
                db.query(UserRecommendation).filter(
                    UserRecommendation.user_id == user_id
                ).delete()
                
                # Generate new recommendations
                recommendations = recommender.recommend(user_id, db, algorithm, limit)
                
                for rec in recommendations:
                    db_rec = UserRecommendation(
                        user_id=user_id,
                        package_id=rec['package_id'],
                        algorithm=algorithm,
                        score=rec['score'],
                        reason=rec['reason'],
                        metadata={
                            'algorithms': rec['algorithms']
                        },
                        expires_at=datetime.utcnow() + timedelta(hours=24)
                    )
                    db.add(db_rec)
                
                db.commit()
                processed += 1
                
                if processed % 10 == 0:
                    logger.info(f"Processed {processed}/{len(user_ids)} users")
                    
            except Exception as e:
                logger.error(f"Error processing user {user_id}: {e}")
                errors += 1
                db.rollback()
        
        logger.info(f"Batch processing complete: {processed} processed, {errors} errors")
        
    finally:
        db.close()


def process_package_similarities(package_ids: list):
    """Calculate similarities for all package pairs"""
    from database import SessionLocal
    
    db = SessionLocal()
    try:
        # Clear old similarities
        db.query(PackageSimilarity).delete()
        
        packages = db.query(Package).filter(Package.id.in_(package_ids)).all()
        package_map = {p.id: p for p in packages}
        
        processed = 0
        total_pairs = len(packages) * (len(packages) - 1) // 2
        
        for i, pkg1_id in enumerate(package_ids):
            for pkg2_id in package_ids[i+1:]:
                try:
                    pkg1 = package_map[pkg1_id]
                    pkg2 = package_map[pkg2_id]
                    
                    # Content-based similarity
                    content_sim = content_based.calculate_similarity(pkg1, pkg2)
                    
                    # Store similarity (both directions)
                    sim1 = PackageSimilarity(
                        package_id_1=pkg1_id,
                        package_id_2=pkg2_id,
                        algorithm='content_based',
                        similarity_score=content_sim
                    )
                    db.add(sim1)
                    
                    sim2 = PackageSimilarity(
                        package_id_1=pkg2_id,
                        package_id_2=pkg1_id,
                        algorithm='content_based',
                        similarity_score=content_sim
                    )
                    db.add(sim2)
                    
                    processed += 1
                    
                    if processed % 100 == 0:
                        db.commit()
                        logger.info(f"Processed {processed}/{total_pairs} package pairs")
                        
                except Exception as e:
                    logger.error(f"Error calculating similarity for {pkg1_id}-{pkg2_id}: {e}")
        
        db.commit()
        logger.info(f"Package similarity calculation complete: {processed} pairs processed")
        
    finally:
        db.close()


def process_user_preferences(user_ids: list):
    """Calculate preference vectors for all users"""
    from database import SessionLocal
    
    db = SessionLocal()
    try:
        processed = 0
        
        for user_id in user_ids:
            try:
                # Get user's bookings
                bookings = db.query(Package).join(
                    UserRecommendation.__table__,
                    Package.id == UserRecommendation.package_id
                ).filter(
                    UserRecommendation.user_id == user_id,
                    UserRecommendation.is_booked == True
                ).all()
                
                if bookings:
                    # Calculate preference vector from bookings
                    destinations = [b.destination_id for b in bookings if b.destination_id]
                    avg_price = sum(b.price for b in bookings if b.price) / len(bookings) if bookings else 0
                    avg_duration = sum(
                        (b.duration_days or 0) + (b.duration_nights or 0)
                        for b in bookings
                    ) / len(bookings) if bookings else 0
                    
                    # Update or create user preference
                    user_pref = db.query(UserPreference).filter(
                        UserPreference.user_id == user_id
                    ).first()
                    
                    if not user_pref:
                        user_pref = UserPreference(user_id=user_id)
                        db.add(user_pref)
                    
                    user_pref.preferred_destinations = destinations
                    user_pref.min_price = avg_price * 0.8
                    user_pref.max_price = avg_price * 1.5
                    user_pref.min_duration = max(1, int(avg_duration * 0.8))
                    user_pref.max_duration = int(avg_duration * 1.5)
                    user_pref.last_calculated_at = datetime.utcnow()
                    
                    db.commit()
                    processed += 1
                    
            except Exception as e:
                logger.error(f"Error processing preferences for user {user_id}: {e}")
                db.rollback()
        
        logger.info(f"User preference calculation complete: {processed} users processed")
        
    finally:
        db.close()
