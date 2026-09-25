"""Orkestrasi Item-Based Collaborative Filtering: ranking Top-N."""

from typing import Dict, List

import pandas as pd

from app.ml import weighted_sum


def rank_items(
    matrix: pd.DataFrame,
    similarity_matrix: pd.DataFrame,
    user_id: int,
    candidates,
    exclude=None,
    limit: int = 5,
) -> List[Dict]:
    """Ranking kandidat berdasar prediksi rating tertinggi (Top-N)."""
    exclude = set(exclude or [])

    if user_id not in matrix.index or similarity_matrix.empty:
        return []

    user_ratings = matrix.loc[user_id].dropna()

    scored = []
    for product_id in candidates:
        if product_id in exclude or product_id in user_ratings.index:
            continue
        if product_id not in similarity_matrix.index:
            continue

        predicted = weighted_sum.predict(user_ratings, similarity_matrix.loc[product_id])
        if predicted is None:
            continue

        scored.append(
            {
                "product_id": int(product_id),
                "predicted_rating": round(predicted, 4),
            }
        )

    scored.sort(key=lambda row: (-row["predicted_rating"], row["product_id"]))

    for rank, row in enumerate(scored[:limit], start=1):
        row["rank"] = rank

    return scored[:limit]
