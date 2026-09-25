"""CLI: jalankan training pipeline langsung.

Penggunaan (dari folder recommendation-engine):
    python scripts/train.py
"""

import json
import pathlib
import sys

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parents[1]))

from app.ml import trainer  # noqa: E402


def main() -> None:
    try:
        result = trainer.train()
    except trainer.TrainingError as exc:
        print(json.dumps({"success": False, "error": str(exc)}, indent=2))
        sys.exit(1)

    print(json.dumps({"success": True, "result": result}, indent=2, default=str))


if __name__ == "__main__":
    main()
