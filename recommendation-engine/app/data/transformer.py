"""Transformasi rating menjadi user-item matrix."""

import pandas as pd


def build_user_item_matrix(ratings: pd.DataFrame) -> pd.DataFrame:
    """Pivot long-format ratings menjadi matriks user × item (NaN = belum dinilai)."""
    if ratings is None or ratings.empty:
        return pd.DataFrame()

    matrix = ratings.pivot_table(
        index="user_id",
        columns="product_id",
        values="rating",
        aggfunc="mean",
    )

    return matrix.astype(float)
