"""Endpoint model: status, retrain (background), evaluasi MAE."""

import threading
from datetime import datetime
from typing import Optional

from fastapi import APIRouter, BackgroundTasks, HTTPException

from app.api.schemas.model import RetrainRequest
from app.core.config import ALGORITHM, SIMILARITY_METHOD
from app.data import cleaner, loader, transformer
from app.ml import trainer
from app.services import evaluation_service, similarity_service

router = APIRouter(tags=["model"])


def _retrain_job(triggered_by: Optional[int], job_id: str):
    """Background task: jalankan training penuh tanpa memblokir request."""
    try:
        trainer.train(triggered_by=triggered_by)
    except Exception as exc:  # pragma: no cover - log sederhana
        print(f"[{job_id}] retraining gagal: {exc}")


@router.get("/api/v1/model/status")
def model_status():
    try:
        model = loader.load_active_model()
    except Exception:
        raise HTTPException(503, {"code": "DATABASE_UNAVAILABLE", "message": "Database tidak terjangkau"})

    if not model:
        return {
            "status": "not_trained",
            "version": None,
            "algorithm": ALGORITHM,
            "similarity": SIMILARITY_METHOD,
            "mae": None,
            "trained_at": None,
            "training_in_progress": trainer.is_training(),
        }

    return {
        "status": model.get("status"),
        "version": model.get("version"),
        "algorithm": model.get("algorithm"),
        "similarity": model.get("similarity_method"),
        "mae": float(model["mae"]) if model.get("mae") is not None else None,
        "trained_at": model.get("training_finished_at").isoformat() if model.get("training_finished_at") else None,
        "training_in_progress": trainer.is_training(),
        "total_users": model.get("total_users"),
        "total_products": model.get("total_products"),
        "total_ratings": model.get("total_ratings"),
    }


@router.post("/api/v1/model/retrain")
def retrain(payload: RetrainRequest, background_tasks: BackgroundTasks):
    if trainer.is_training():
        raise HTTPException(409, {"code": "TRAINING_IN_PROGRESS", "message": "Training sedang berjalan"})

    rows = loader.query("SELECT COUNT(*) AS c FROM recommendation_models")
    seq = (rows[0]["c"] if rows else 0) + 1
    job_id = f"training-{datetime.now():%Y%m%d}-{seq:03d}"

    background_tasks.add_task(_retrain_job, payload.triggered_by, job_id)

    return {
        "success": True,
        "message": "Model retraining started",
        "job_id": job_id,
    }


@router.get("/api/v1/model/evaluation")
def evaluation():
    model = loader.load_active_model()

    if not model:
        raise HTTPException(503, {"code": "MODEL_NOT_READY", "message": "Recommendation model is not ready"})

    ratings = cleaner.clean_ratings(loader.load_ratings())
    matrix = transformer.build_user_item_matrix(ratings)
    similarity = loader.load_similarity_matrix(model["id"])

    mae, total_samples = evaluation_service.evaluate(matrix, similarity)

    if mae is None:
        mae = float(model["mae"]) if model.get("mae") is not None else None

    return {
        "model_version": model.get("version"),
        "metric": "MAE",
        "value": None if mae is None else round(float(mae), 6),
        "total_samples": total_samples,
    }
