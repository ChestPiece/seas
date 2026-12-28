"""Reads {"students": [...]} as JSON on stdin and writes {"results": [...]} on stdout. Called by EngagementService.php."""
import json
import sys
from pathlib import Path

import scoring

MODEL = Path(__file__).parent / "artifacts" / "model.joblib"


def load_model(config: dict) -> dict | None:
    if not MODEL.exists():
        return None
    import joblib
    try:
        saved = joblib.load(MODEL)
    except Exception as error:  # usually another scikit-learn version
        print(f"Model not usable, using score bands: {error}", file=sys.stderr)
        return None
    # A model trained with other weights would contradict the new score.
    return saved if saved["config"] == config else None


def main() -> None:
    config = scoring.load_config()
    results = []
    for raw in json.load(sys.stdin)["students"]:
        ind = scoring.indicators(raw, config)
        value = scoring.score(ind, config)
        results.append({"enrollment_id": raw["enrollment_id"], "indicators": ind, "score": value,
                        "category": None if value is None else scoring.category(value), "model_used": "rule_based"})

    full = [r for r in results if None not in r["indicators"].values()]
    saved = load_model(config) if full else None
    if saved:
        import pandas as pd
        rows = pd.DataFrame([r["indicators"] for r in full])[scoring.INDICATORS]
        for result, label in zip(full, saved["model"].predict(rows)):
            result.update(category=str(label), model_used=saved["name"])
    json.dump({"results": results}, sys.stdout)


if __name__ == "__main__":
    main()
