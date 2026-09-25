"""Pydantic schemas untuk endpoint rekomendasi."""

from typing import Optional

from pydantic import BaseModel, Field


class RecommendationRequest(BaseModel):
    user_id: int
    source_product_id: Optional[int] = None
    limit: int = Field(default=5, ge=1, le=20)


class RecommendationItem(BaseModel):
    product_id: int
    predicted_rating: float
    rank: int


class RecommendationResponse(BaseModel):
    success: bool
    model_version: str
    algorithm: str
    recommendations: list[RecommendationItem]
