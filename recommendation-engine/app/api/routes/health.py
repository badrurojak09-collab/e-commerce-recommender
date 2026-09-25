"""Endpoint health check."""

from fastapi import APIRouter

from app.data import loader

router = APIRouter(tags=["health"])


@router.get("/api/v1/health")
def health():
    try:
        model = loader.load_active_model()
    except Exception:
        return {
            "status": "degraded",
            "service": "recommendation-engine",
            "model_version": None,
            "database": "unreachable",
        }

    return {
        "status": "ok",
        "service": "recommendation-engine",
        "model_version": model.get("version") if model else None,
        "database": "connected",
    }
