"""Akses data dari MySQL (database yang sama dengan web)."""

from typing import List, Dict, Any

import pandas as pd
import pymysql

from app.core.config import DB_CONFIG


def connect():
    return pymysql.connect(**DB_CONFIG)


def query(sql: str, params: tuple = ()) -> List[Dict[str, Any]]:
    conn = connect()
    try:
        with conn.cursor() as cursor:
            cursor.execute(sql, params)
            return list(cursor.fetchall())
    finally:
        conn.close()


def load_ratings() -> pd.DataFrame:
    """Ambil semua rating eksplisit konsumen (input utama Collaborative Filtering)."""
    rows = query(
        """
        SELECT r.id, r.user_id, r.product_id, r.order_id, r.rating, r.created_at
        FROM ratings r
        JOIN products p ON p.id = r.product_id
        WHERE p.deleted_at IS NULL AND p.is_active = 1
        """
    )

    return pd.DataFrame(rows, columns=["id", "user_id", "product_id", "order_id", "rating", "created_at"])


def load_active_product_ids() -> set:
    rows = query("SELECT id FROM products WHERE deleted_at IS NULL AND is_active = 1")
    return {row["id"] for row in rows}


def load_model(model_id: int) -> Dict[str, Any]:
    rows = query("SELECT * FROM recommendation_models WHERE id = %s", (model_id,))
    return rows[0] if rows else {}


def load_active_model() -> Dict[str, Any]:
    rows = query(
        "SELECT * FROM recommendation_models WHERE status = 'active' ORDER BY id DESC LIMIT 1"
    )
    return rows[0] if rows else {}


def load_similarity_matrix(model_id: int) -> pd.DataFrame:
    """Bangun matriks kemiripan item dari tabel offline item_similarities."""
    rows = query(
        "SELECT product_id, similar_product_id, similarity_score FROM item_similarities WHERE model_id = %s",
        (model_id,),
    )

    if not rows:
        return pd.DataFrame()

    frame = pd.DataFrame(rows)
    matrix = frame.pivot(index="product_id", columns="similar_product_id", values="similarity_score")
    return matrix.astype(float)
