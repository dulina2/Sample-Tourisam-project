from fastapi import APIRouter
from datetime import datetime

router = APIRouter()


@router.get("/")
async def health_check():
    """Health check endpoint"""
    return {
        "status": "healthy",
        "timestamp": datetime.utcnow().isoformat(),
        "service": "recommendation-engine"
    }


@router.get("/ready")
async def readiness_check():
    """Readiness check"""
    return {
        "status": "ready",
        "timestamp": datetime.utcnow().isoformat()
    }
