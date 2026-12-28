"""Engagement score rules from section 2.3 of the proposal. Weights and targets live in config.json."""
import json
from pathlib import Path

INDICATORS = ["attendance", "lms", "assignments", "marks", "quizzes"]
BANDS = [(75, "highly_engaged"), (50, "moderately_engaged"), (35, "low_engaged"), (0, "at_risk")]


def load_config() -> dict:
    return json.loads((Path(__file__).parent / "config.json").read_text(encoding="utf-8"))


def indicators(raw: dict, config: dict) -> dict:
    """Five values from 0 to 100. An indicator without any data is None."""
    def percent(part, whole):
        return round(100 * part / whole, 2) if whole else None

    targets, points = config["weekly_targets"], config["submission_points"]
    lms = None
    if raw["weeks"]:
        ratios = [min(raw[name] / (target * raw["weeks"]), 1) for name, target in targets.items()]
        lms = percent(sum(ratios), len(ratios))
    counts = raw["assignments"] or {}
    return {
        "attendance": percent(raw["attended"], raw["classes"]),
        "lms": lms,
        "assignments": percent(sum(points[k] * n for k, n in counts.items()) / 100, sum(counts.values())),
        "marks": percent(raw["obtained"], raw["possible"]),
        "quizzes": percent(raw["quizzes_attempted"], raw["quizzes_total"]),
    }


def score(ind: dict, config: dict) -> float | None:
    """Weighted mean. Weights of missing indicators are shared among the others."""
    known = {k: w for k, w in config["weights"].items() if ind[k] is not None}
    if not known:
        return None
    return round(sum(ind[k] * w for k, w in known.items()) / sum(known.values()), 2)


def category(value: float) -> str:
    return next(name for floor, name in BANDS if value >= floor)
