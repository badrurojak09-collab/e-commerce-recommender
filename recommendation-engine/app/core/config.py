"""Konfigurasi engine: kredensial DB dibaca dari environment (sama dengan web)."""

import os
from pathlib import Path

import pymysql.cursors

BASE_DIR = Path(__file__).resolve().parents[2]

DB_CONFIG = {
    "host": os.environ.get("DB_HOST", "127.0.0.1"),
    "port": int(os.environ.get("DB_PORT", "3306")),
    "user": os.environ.get("DB_USERNAME", "sinar"),
    "password": os.environ.get("DB_PASSWORD", "sinar"),
    "database": os.environ.get("DB_DATABASE", "sinar_jaya"),
    "charset": "utf8mb4",
    "cursorclass": pymysql.cursors.DictCursor,
    "autocommit": False,
}

MODEL_DIR = Path(os.environ.get("MODEL_DIR", str(BASE_DIR / "models" / "similarity")))
MODEL_DIR.mkdir(parents=True, exist_ok=True)

ALGORITHM = "Item-Based Collaborative Filtering"
SIMILARITY_METHOD = "Adjusted Cosine Similarity"
ALGORITHM_CODE = "item_based_collaborative_filtering"

MIN_RATINGS = 5  # minimum rating agar training bisa dijalankan
