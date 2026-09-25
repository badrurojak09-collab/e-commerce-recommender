"""Prediksi rating dengan Weighted Sum.

pred(u, i) = Σ_j (sim(i, j) · r_uj) / Σ_j sim(i, j)

diambil dari item j yang sudah dinilai user u dengan similarity > 0.
"""

from typing import Optional

import pandas as pd


def predict(user_ratings: pd.Series, item_similarities: pd.Series) -> Optional[float]:
    """Prediksi rating user untuk satu item. user_ratings = rating user (index: product_id)."""
    if user_ratings is None or user_ratings.empty or item_similarities is None or item_similarities.empty:
        return None

    common = user_ratings.index.intersection(item_similarities.index)
    if len(common) == 0:
        return None

    sims = item_similarities.loc[common]
    sims = sims[sims > 0]

    if sims.empty:
        return None

    ratings = user_ratings.loc[sims.index]
    denominator = float(sims.sum())

    if denominator <= 0:
        return None

    predicted = float((sims * ratings).sum() / denominator)

    # rating tetap dalam skala 1-5
    return max(1.0, min(5.0, predicted))
