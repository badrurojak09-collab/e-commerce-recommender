"""Service wrapper untuk prediksi dan ranking."""

from typing import Dict, List

import pandas as pd

from app.ml import collaborative_filtering


def recommend_top_n(
    matrix: pd.DataFrame,
    similarity_matrix: pd.DataFrame,
    user_id: int,
    candidate_ids,
    exclude=None,
    limit: int = 5,
) -> List[Dict]:
    """Top-N rekomendasi personal (Weighted Sum + ranking)."""
    return collaborative_filtering.rank_items(
        matrix=matrix,
        similarity_matrix=similarity_matrix,
        user_id=user_id,
        candidates=candidate_ids,
        exclude=exclude,
        limit=limit,
    )
