"""Pipeline training lengkap sesuai skripsi:

Load data → Data Cleaning → User-Item Matrix → Adjusted Cosine Similarity
→ Simpan offline similarity matrix → Prediksi (Weighted Sum) → Evaluasi MAE
→ Simpan versi model (status active).
"""

import threading
from datetime import datetime
from typing import Dict, Optional

from app.core.config import (
    ALGORITHM,
    MIN_RATINGS,
    MODEL_DIR,
    SIMILARITY_METHOD,
)
from app.data import cleaner, loader, transformer
from app.services import evaluation_service, similarity_service

TRAINING_LOCK = threading.Lock()


class TrainingError(Exception):
    """Training gagal karena data tidak memadai atau sedang berjalan."""


def is_training() -> bool:
    return TRAINING_LOCK.locked()


def next_version() -> str:
    rows = loader.query("SELECT COUNT(*) AS c FROM recommendation_models")
    return f"v{(rows[0]['c'] if rows else 0) + 1}.0.0"


def train(triggered_by: Optional[int] = None) -> Dict:
    """Jalankan training secara sinkron (dipanggil sebagai background task)."""
    if not TRAINING_LOCK.acquire(blocking=False):
        raise TrainingError("TRAINING_IN_PROGRESS")

    try:
        return _run(triggered_by)
    finally:
        TRAINING_LOCK.release()


def _run(triggered_by: Optional[int]) -> Dict:
    version = next_version()

    conn = loader.connect()
    model_id = None
    try:
        with conn.cursor() as cursor:
            cursor.execute(
                """
                INSERT INTO recommendation_models
                    (version, algorithm, similarity_method, training_started_at, status, created_at, updated_at)
                VALUES (%s, %s, %s, %s, 'training', %s, %s)
                """,
                (version, ALGORITHM, SIMILARITY_METHOD, datetime.now(), datetime.now(), datetime.now()),
            )
            model_id = cursor.lastrowid
        conn.commit()
    except Exception:
        conn.close()
        raise

    try:
        raw = loader.load_ratings()
        ratings = cleaner.clean_ratings(raw)

        if ratings.empty or len(ratings) < MIN_RATINGS:
            raise TrainingError(
                f"Data rating tidak mencukupi untuk training (minimum {MIN_RATINGS}, tersedia {len(ratings)})."
            )

        matrix = transformer.build_user_item_matrix(ratings)
        similarity = similarity_service.compute_similarity(matrix)

        if similarity.empty:
            raise TrainingError("Similarity matrix kosong — periksa data rating.")

        mae, total_samples = evaluation_service.evaluate(matrix, similarity)

        # simpan matrix hasil training ke file lokal
        matrix_file = MODEL_DIR / f"similarity-{version}.csv"
        similarity.to_csv(matrix_file)
        matrix_path = f"models/similarity/similarity-{version}.csv"

        pairs = []
        for product_id in similarity.index:
            for other_id in similarity.columns:
                if product_id == other_id:
                    continue
                score = float(similarity.at[product_id, other_id])
                if score > 0:
                    pairs.append((int(model_id), int(product_id), int(other_id), round(score, 8)))

        with conn.cursor() as cursor:
            if pairs:
                cursor.executemany(
                    """
                    INSERT INTO item_similarities
                        (model_id, product_id, similar_product_id, similarity_score, created_at)
                    VALUES (%s, %s, %s, %s, NOW())
                    """,
                    pairs,
                )

            cursor.execute(
                """
                UPDATE recommendation_models
                SET mae = %s,
                    total_users = %s,
                    total_products = %s,
                    total_ratings = %s,
                    status = 'active',
                    matrix_path = %s,
                    training_finished_at = %s,
                    updated_at = NOW()
                WHERE id = %s
                """,
                (
                    None if mae is None else round(mae, 6),
                    int(matrix.shape[0]),
                    int(matrix.shape[1]),
                    int(len(ratings)),
                    matrix_path,
                    datetime.now(),
                    model_id,
                ),
            )
        conn.commit()

        # versi sebelumnya tetap tersimpan sebagai riwayat;
        # active model = versi dengan id terbaru yang berstatus active.

        return {
            "model_id": int(model_id),
            "version": version,
            "mae": None if mae is None else round(mae, 6),
            "total_samples": total_samples,
            "total_users": int(matrix.shape[0]),
            "total_products": int(matrix.shape[1]),
            "total_ratings": int(len(ratings)),
            "similarity_pairs": len(pairs),
            "matrix_path": matrix_path,
            "triggered_by": triggered_by,
        }
    except Exception as exc:
        try:
            with conn.cursor() as cursor:
                cursor.execute(
                    "UPDATE recommendation_models SET status = 'failed', training_finished_at = %s, updated_at = NOW() WHERE id = %s",
                    (datetime.now(), model_id),
                )
            conn.commit()
        finally:
            pass
        raise exc
    finally:
        conn.close()
