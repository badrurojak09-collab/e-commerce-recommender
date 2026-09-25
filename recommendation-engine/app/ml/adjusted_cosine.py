"""Adjusted Cosine Similarity (item-item).

sim(i, j) = Σ_u (r̂_ui · r̂_uj) / sqrt(Σ_u r̂_ui² · Σ_u r̂_uj²)

dengan r̂ = rating yang sudah di-adjust terhadap rata-rata rating user (mean per user).
"""

import numpy as np
import pandas as pd


def compute(matrix: pd.DataFrame) -> pd.DataFrame:
    """Hitung matriks kemiripan item dari user-item matrix (NaN = belum dinilai)."""
    if matrix is None or matrix.empty or matrix.shape[1] < 2:
        return pd.DataFrame()

    # 1. mean-adjusted rating per user
    user_means = matrix.mean(axis=1)
    centered = matrix.sub(user_means, axis=0)

    # 2. item yang belum dinilai user → kontribusi 0
    filled = centered.fillna(0.0)

    # 3. dot product antar item (hanya user yang menilai keduanya)
    dot = filled.T @ filled

    # 4. norm per item
    squared = pd.Series(np.diag(dot.to_numpy()), index=dot.index, dtype=float)
    norms = np.sqrt(squared.clip(lower=0).to_numpy())
    denom = np.outer(norms, norms)

    values = np.divide(
        dot.to_numpy(),
        denom,
        out=np.zeros_like(dot.to_numpy(), dtype=float),
        where=denom > 0,
    )

    similarity = pd.DataFrame(np.clip(values, -1.0, 1.0), index=dot.index, columns=dot.columns)

    for item_id in similarity.index:
        similarity.at[item_id, item_id] = 1.0

    return similarity
