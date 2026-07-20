from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from contextlib import asynccontextmanager
from routers import recommendations, health, batch
from database import engine, Base
import logging

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)


@asynccontextmanager
async def lifespan(app: FastAPI):
    # Startup
    logger.info("Starting Recommendation Engine...")
    # Create tables if they don't exist
    Base.metadata.create_all(bind=engine)
    logger.info("Database tables checked/created")
    yield
    # Shutdown
    logger.info("Shutting down Recommendation Engine...")


app = FastAPI(
    title="Tourism Recommendation Engine",
    description="Hybrid recommendation system using content-based filtering, collaborative filtering, and OpenAI",
    version="1.0.0",
    lifespan=lifespan
)

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Include routers
app.include_router(health.router, prefix="/api/health", tags=["Health"])
app.include_router(recommendations.router, prefix="/api/recommendations", tags=["Recommendations"])
app.include_router(batch.router, prefix="/api/batch", tags=["Batch Processing"])


@app.get("/")
async def root():
    return {
        "message": "Tourism Recommendation Engine API",
        "version": "1.0.0",
        "docs": "/docs"
    }


if __name__ == "__main__":
    import uvicorn
    import os
    
    host = os.getenv("API_HOST", "0.0.0.0")
    port = int(os.getenv("API_PORT", "8000"))
    reload = os.getenv("API_RELOAD", "true").lower() == "true"
    
    uvicorn.run(
        "main:app",
        host=host,
        port=port,
        reload=reload
    )
