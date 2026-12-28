import json
import subprocess
import sys
from pathlib import Path

import pytest

ML = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ML))
import scoring  # noqa: E402

CONFIG = scoring.load_config()
RAW = {
    "enrollment_id": 1, "attended": 16, "classes": 20, "weeks": 10,
    "logins": 30, "lecture_views": 24, "study_minutes": 1080, "activity_count": 60,
    "assignments": {"on_time": 1, "late": 1, "resubmitted": 0, "missing": 0},
    "obtained": 25, "possible": 50, "quizzes_attempted": 3, "quizzes_total": 4,
}


def test_weights_sum_to_one():
    assert sum(CONFIG["weights"].values()) == pytest.approx(1)


def test_indicators_from_raw_counts():
    assert scoring.indicators(RAW, CONFIG) == {"attendance": 80, "lms": 60, "assignments": 80, "marks": 50, "quizzes": 75}


def test_lms_ratio_is_capped_per_measure():
    raw = RAW | {"logins": 5000, "lecture_views": 0, "study_minutes": 0, "activity_count": 0}
    assert scoring.indicators(raw, CONFIG)["lms"] == 25


def test_hand_computed_score():
    ind = {"attendance": 80, "lms": 60, "assignments": 70, "marks": 50, "quizzes": 100}
    assert scoring.score(ind, CONFIG) == 71.0


def test_missing_indicators_rescale_the_other_weights():
    ind = {"attendance": 80, "lms": None, "assignments": None, "marks": 50, "quizzes": None}
    assert scoring.score(ind, CONFIG) == round((80 * 0.25 + 50 * 0.20) / 0.45, 2)


def test_no_data_gives_no_score_and_no_division_by_zero():
    raw = {"enrollment_id": 1, "attended": 0, "classes": 0, "weeks": 0, "logins": 0, "lecture_views": 0, "study_minutes": 0,
           "activity_count": 0, "assignments": {}, "obtained": 0, "possible": 0, "quizzes_attempted": 0, "quizzes_total": 0}
    ind = scoring.indicators(raw, CONFIG)
    assert set(ind.values()) == {None}
    assert scoring.score(ind, CONFIG) is None


@pytest.mark.parametrize("value,expected", [
    (0, "at_risk"), (34.99, "at_risk"), (35, "low_engaged"), (49.99, "low_engaged"), (50, "moderately_engaged"),
    (74.99, "moderately_engaged"), (75, "highly_engaged"), (100, "highly_engaged"),
])
def test_band_edges(value, expected):
    assert scoring.category(value) == expected


def predict(students):
    run = subprocess.run([sys.executable, str(ML / "predict.py")], input=json.dumps({"students": students}), capture_output=True, text=True)
    assert run.returncode == 0, run.stderr
    return json.loads(run.stdout)["results"]


def test_predict_uses_the_classifier_only_with_full_data():
    full, partial, empty = predict([RAW, RAW | {"enrollment_id": 2, "quizzes_total": 0}, {**RAW, "enrollment_id": 3, "classes": 0, "weeks": 0, "assignments": {}, "possible": 0, "quizzes_total": 0}])
    assert full["model_used"] in ("decision_tree", "random_forest")
    assert full["score"] == scoring.score(scoring.indicators(RAW, CONFIG), CONFIG)
    assert partial["model_used"] == "rule_based"
    assert empty["score"] is None and empty["category"] is None


def test_saved_model_passed_the_accuracy_gate():
    metrics = json.loads((ML / "artifacts" / "metrics.json").read_text())
    assert metrics["test_accuracy"] >= 0.80
    assert "synthetic" in metrics["data"].lower()
