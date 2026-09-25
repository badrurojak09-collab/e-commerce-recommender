"""Service wrapper untuk perhitungan similarity matrix."""

import pandas as pd

from app.ml import adjusted_cosine


def compute_similarity(matrix: pd.DataFrame) -> pd.DataFrame:
    """Adjusted Cosine Similarity antar produk."""
    return adjusted_cosine.compute(matrix)


def top_similar(similarity_matrix: pd.DataFrame, product_id: int, limit: int = 10) -> list:
    """Daftar produk paling mirip dengan produk tertentu."""
    if similarity_matrix.empty or product_id not in similarity_matrix.index:
        return []

    series = similarity_matrix.loc[product_id].drop(label=product_id, errors="ignore")
    series = series[series > 0].sort_values(ascending=False).head(limit)

    return [
        {"product_id": int(pid), "similarity_score": round(float(score), 6)}
        for pid, score in series.items()
    ]
