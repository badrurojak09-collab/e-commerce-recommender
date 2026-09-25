"""Layanan rekomendasi: membangun prediksi Top-N dari offline similarity matrix."""

from typing import Dict, List, Optional

from app.core.config import ALGORITHM, ALGORITHM_CODE
from app.data import cleaner, loader, transformer
from app.services import prediction_service


class ModelNotReady(Exception):
    """Model aktif belum tersedia (belum pernah training)."""


def get_recommendations(
    user_id: int,
    source_product_id: Optional[int] = None,
    limit: int = 5,
) -> Dict:
    model = loader.load_active_model()
    if not model:
        raise ModelNotReady()

    ratings = cleaner.clean_ratings(loader.load_ratings())
    matrix = transformer.build_user_item_matrix(ratings)
    similarity = loader.load_similarity_matrix(model["id"])
    active_ids = loader.load_active_product_ids()

    if matrix.empty or similarity.empty:
        raise ModelNotReady()

    if user_id in matrix.index and not matrix.loc[user_id].dropna().empty:
        rated = set(matrix.loc[user_id].dropna().index)
        candidates = sorted(active_ids - rated)

        items = prediction_service.recommend_top_n(
            matrix=matrix,
            similarity_matrix=similarity,
            user_id=user_id,
            candidate_ids=candidates,
            exclude={source_product_id} if source_product_id else None,
            limit=limit,
        )
    else:
        # Fallback: user belum punya rating di matrix → manfaatkan kemiripan
        # dengan produk yang sedang dilihat (tetap item-based, bukan best seller;
        # cold-start best seller ditangani oleh sisi web).
        items = _similarity_fallback(similarity, matrix, active_ids, source_product_id, limit)

    return {
        "model_version": model["version"],
        "algorithm": ALGORITHM_CODE,
        "algorithm_label": ALGORITHM,
        "items": items,
    }


def _similarity_fallback(similarity, matrix, active_ids, source_product_id, limit) -> List[Dict]:
    if not source_product_id or source_product_id not in similarity.index:
        return []

    series = (
        similarity.loc[source_product_id]
        .drop(labels=[source_product_id], errors="ignore")
        .drop(labels=[pid for pid in similarity.loc[source_product_id].index if pid not in active_ids], errors="ignore")
    )
    series = series[series > 0].sort_values(ascending=False).head(limit)

    items = []
    for rank, (product_id, score) in enumerate(series.items(), start=1):
        if product_id in matrix.columns:
            predicted = matrix[product_id].mean()
            predicted = 0.0 if predicted != predicted else float(predicted)
        else:
            predicted = 0.0

        items.append(
            {
                "product_id": int(product_id),
                "predicted_rating": round(predicted, 4),
                "rank": rank,
                "similarity": round(float(score), 4),
            }
        )

    return items
