"""Builds SYNTHETIC training records. No real student is described here.

Every student gets a hidden engagement level that drives attendance, activity, submissions, marks and quizzes.
The label is the category of (rule score + random noise). The noise stands for a teacher who judges
a student slightly differently from the formula. NOISE_SD and SEED were fixed before any training.
"""
import numpy as np
import pandas as pd

import scoring

SEED = 42
RECORDS = 2000
NOISE_SD = 3.0


def generate() -> pd.DataFrame:
    rng = np.random.default_rng(SEED)
    config = scoring.load_config()
    rows = []
    for level in rng.uniform(0, 1, RECORDS):
        def habit():
            return float(np.clip(level + rng.normal(0, 0.12), 0, 1))

        weeks = int(rng.integers(6, 17))
        classes, quizzes, tasks = weeks * 2, int(rng.integers(3, 7)), int(rng.integers(3, 6))
        activity = habit()
        raw = {
            "classes": classes, "attended": int(rng.binomial(classes, habit())), "weeks": weeks,
            **{k: int(rng.poisson(1.1 * activity * t * weeks)) for k, t in config["weekly_targets"].items()},
            "quizzes_total": quizzes, "quizzes_attempted": int(rng.binomial(quizzes, habit())),
            "possible": 100, "obtained": float(np.clip(rng.normal(20 + 75 * habit(), 6), 0, 100)),
        }
        p = habit()
        outcome = rng.multinomial(tasks, [p * 0.85, p * 0.10, p * 0.05, 1 - p])
        raw["assignments"] = dict(zip(["on_time", "late", "resubmitted", "missing"], map(int, outcome)))
        ind = scoring.indicators(raw, config)
        value = scoring.score(ind, config)
        rows.append({**ind, "score": value, "label": scoring.category(float(np.clip(value + rng.normal(0, NOISE_SD), 0, 100)))})
    return pd.DataFrame(rows)
