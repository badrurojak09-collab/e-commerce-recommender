"""Endpoint rekomendasi Top-N."""

from fastapi import APIRouter, HTTPException

from app.api.schemas.recommendation import RecommendationRequest
from app.services import recommendation_service

router = APIRouter(tags=["recommendations"])


@router.post("/api/v1/recommendations")
def create_recommendations(payload: RecommendationRequest):
    try:
        data = recommendation_service.get_recommendations(
            user_id=payload.user_id,
            source_product_id=payload.source_product_id,
            limit=payload.limit,
        )
    except recommendation_service.ModelNotReady:
        raise HTTPException(
            503,
            {"code": "MODEL_NOT_READY", "message": "Recommendation model is not ready"},
        )

    return {
        "success": True,
        "model_version": data["model_version"],
        "algorithm": data["algorithm"],
        "recommendations": data["items"],
    }
