"""CLI: export offline similarity matrix model aktif ke CSV.

Penggunaan (dari folder recommendation-engine):
    python scripts/export_matrix.py
"""

import json
import pathlib
import sys

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parents[1]))

from app.core.config import MODEL_DIR  # noqa: E402
from app.data import loader  # noqa: E402


def main() -> None:
    model = loader.load_active_model()

    if not model:
        print(json.dumps({"success": False, "error": "Belum ada model aktif"}))
        sys.exit(1)

    similarity = loader.load_similarity_matrix(model["id"])

    if similarity.empty:
        print(json.dumps({"success": False, "error": "Matrix kosong"}))
        sys.exit(1)

    target = MODEL_DIR / f"export-{model['version']}.csv"
    similarity.to_csv(target)

    print(json.dumps({"success": True, "path": str(target), "shape": list(similarity.shape)}, indent=2))


if __name__ == "__main__":
    main()
