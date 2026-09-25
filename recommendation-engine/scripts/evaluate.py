"""CLI: evaluasi MAE model aktif.

Penggunaan (dari folder recommendation-engine):
    python scripts/evaluate.py
"""

import json
import pathlib
import sys

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parents[1]))

from app.data import cleaner, loader, transformer  # noqa: E402
from app.services import evaluation_service  # noqa: E402


def main() -> None:
    model = loader.load_active_model()

    if not model:
        print(json.dumps({"success": False, "error": "Belum ada model aktif"}))
        sys.exit(1)

    ratings = cleaner.clean_ratings(loader.load_ratings())
    matrix = transformer.build_user_item_matrix(ratings)
    similarity = loader.load_similarity_matrix(model["id"])

    mae, samples = evaluation_service.evaluate(matrix, similarity)

    print(
        json.dumps(
            {
                "success": True,
                "model_version": model["version"],
                "metric": "MAE",
                "value": None if mae is None else round(mae, 6),
                "total_samples": samples,
            },
            indent=2,
        )
    )


if __name__ == "__main__":
    main()
