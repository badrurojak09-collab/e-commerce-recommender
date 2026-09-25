"""Data cleaning sesuai tahapan skripsi.

Menghilangkan data tidak lengkap, duplikasi, dan nilai di luar skala 1-5,
kemudian mengagregasi transaksi/rating per (user, product).
"""

import pandas as pd


def clean_ratings(df: pd.DataFrame) -> pd.DataFrame:
    if df is None or df.empty:
        return pd.DataFrame(columns=["user_id", "product_id", "rating"])

    frame = df.copy()

    # 1. data tidak lengkap
    frame = frame.dropna(subset=["user_id", "product_id", "rating"])

    # 2. skala rating valid 1-5
    frame["rating"] = pd.to_numeric(frame["rating"], errors="coerce")
    frame = frame.dropna(subset=["rating"])
    frame = frame[(frame["rating"] >= 1) & (frame["rating"] <= 5)]

    # 3. tipe data
    frame["user_id"] = frame["user_id"].astype(int)
    frame["product_id"] = frame["product_id"].astype(int)
    frame["rating"] = frame["rating"].astype(float)

    # 4. duplikasi (satu user boleh punya beberapa transaksi untuk produk sama → agregasi)
    frame = (
        frame.groupby(["user_id", "product_id"], as_index=False)["rating"]
        .mean()
        .round(2)
    )

    # 5. pertahankan user & product yang benar-benar punya interaksi
    frame = frame[frame.groupby("user_id")["user_id"].transform("size") > 0]

    return frame.reset_index(drop=True)
