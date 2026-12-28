"""Trains the classifier, checks the 80% gate (NFR7) and writes artifacts/model.joblib and artifacts/metrics.json.

Run: python ml/train.py
"""
import json
import sys
from pathlib import Path

import joblib
from sklearn.cluster import KMeans
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import accuracy_score, adjusted_rand_score, confusion_matrix, f1_score, silhouette_score
from sklearn.model_selection import GridSearchCV, train_test_split
from sklearn.tree import DecisionTreeClassifier

import scoring
from generate_data import NOISE_SD, SEED, generate

GATE = 0.80
OUT = Path(__file__).parent / "artifacts"


def main() -> int:
    OUT.mkdir(exist_ok=True)
    data = generate()
    data.to_csv(OUT / "data.csv", index=False)
    X, y = data[scoring.INDICATORS], data["label"]
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, stratify=y, random_state=SEED)

    searches = {
        "decision_tree": GridSearchCV(DecisionTreeClassifier(random_state=SEED), {"max_depth": [4, 6, 8, 12], "min_samples_leaf": [1, 5, 10]}, cv=5),
        "random_forest": GridSearchCV(RandomForestClassifier(random_state=SEED), {"n_estimators": [150], "max_depth": [6, 10, None], "min_samples_leaf": [1, 3]}, cv=5),
    }
    for search in searches.values():
        search.fit(X_train, y_train)
    # The model is chosen on cross-validation only. The test part is used once, for the final figure.
    name = max(searches, key=lambda n: searches[n].best_score_)
    model = searches[name].best_estimator_
    predicted = model.predict(X_test)
    accuracy = accuracy_score(y_test, predicted)

    labels = [band for _, band in scoring.BANDS]
    clusters = KMeans(n_clusters=4, n_init=10, random_state=SEED).fit_predict(X)
    rule = data["score"].map(scoring.category)
    metrics = {
        "data": f"{len(data)} synthetic records, seed {SEED}. Label = category of rule score plus noise (sd {NOISE_SD}). Not real students.",
        "chosen_model": name,
        "chosen_settings": searches[name].best_params_,
        "cross_validation_accuracy": {n: round(s.best_score_, 4) for n, s in searches.items()},
        "test_accuracy": round(accuracy, 4),
        "test_macro_f1": round(f1_score(y_test, predicted, average="macro"), 4),
        "test_records": len(y_test),
        "rule_baseline_accuracy": round(accuracy_score(y_test, rule[y_test.index]), 4),
        "confusion_matrix": {"labels": labels, "rows_true_columns_predicted": confusion_matrix(y_test, predicted, labels=labels).tolist()},
        "kmeans": {"clusters": 4, "silhouette": round(float(silhouette_score(X, clusters)), 4),
                   "adjusted_rand_index_vs_score_bands": round(adjusted_rand_score(rule, clusters), 4)},
    }
    (OUT / "metrics.json").write_text(json.dumps(metrics, indent=2), encoding="utf-8")
    print(json.dumps(metrics, indent=2))
    if accuracy < GATE:
        print(f"Accuracy is below {GATE:.0%}. The model was NOT saved.", file=sys.stderr)
        return 1
    joblib.dump({"name": name, "model": model, "config": scoring.load_config()}, OUT / "model.joblib", compress=3)
    return 0


if __name__ == "__main__":
    sys.exit(main())
