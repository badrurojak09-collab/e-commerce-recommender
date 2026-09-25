"""Evaluasi model: MAE (Mean Absolute Error) dengan holdout rating."""

from typing import Optional, Tuple

import numpy as np
import pandas as pd

from app.ml import weighted_sum


def evaluate(matrix: pd.DataFrame, similarity_matrix: pd.DataFrame, seed: int = 42) -> Tuple[Optional[float], int]:
    """Sembunyikan 1 rating per user (holdout), prediksi, lalu hitung MAE.

    MAE = (1/n) Σ |actual - predicted|

    Nilai MAE dihitung dari data — tidak pernah di-hardcode.
    Mengembalikan (mae, jumlah_sample).
    """
    if matrix is None or matrix.empty or similarity_matrix.empty:
        return None, 0

    rng = np.random.default_rng(seed)
    errors = []

    for user_id in matrix.index:
        rated = matrix.loc[user_id].dropna()
        if len(rated) < 2:
            continue

        held_item = rated.index[int(rng.integers(0, len(rated)))]
        actual = float(rated.loc[held_item])

        remaining = rated.drop(labels=[held_item], errors="ignore")

        if held_item not in similarity_matrix.index:
            continue

        predicted = weighted_sum.predict(remaining, similarity_matrix.loc[held_item])
        if predicted is None:
            continue

        errors.append(abs(actual - predicted))

    if not errors:
        return None, 0

    return float(np.mean(errors)), len(errors)
