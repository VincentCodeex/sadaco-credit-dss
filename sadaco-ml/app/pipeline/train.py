from __future__ import annotations

import json
from datetime import datetime, timezone
from itertools import product
from pathlib import Path
from typing import Any

import joblib
import numpy as np
import pandas as pd
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (
    accuracy_score,
    confusion_matrix,
    f1_score,
    precision_score,
    recall_score,
    roc_auc_score,
)
from sklearn.model_selection import StratifiedKFold
from xgboost import XGBClassifier

from app.config import settings
from app.pipeline.explain import build_shap_explainer, compute_global_shap_summary
from app.pipeline.preprocess import ALL_FEATURES, prepare_training_data


def _evaluate_binary_classifier(model: Any, x_test: np.ndarray, y_test: np.ndarray) -> dict[str, Any]:
    y_pred = model.predict(x_test)
    y_prob = model.predict_proba(x_test)[:, 1]
    cm = confusion_matrix(y_test, y_pred).tolist()

    return {
        "accuracy": round(float(accuracy_score(y_test, y_pred)), 4),
        "precision": round(float(precision_score(y_test, y_pred, zero_division=0)), 4),
        "recall": round(float(recall_score(y_test, y_pred, zero_division=0)), 4),
        "f1": round(float(f1_score(y_test, y_pred, zero_division=0)), 4),
        "roc_auc": round(float(roc_auc_score(y_test, y_prob)), 4),
        "confusion_matrix": cm,
    }


def train_and_save_model(
    df: pd.DataFrame,
    dataset_source: str = "sadaco_historical",
    artifacts_dir: Path | None = None,
    random_state: int = 42,
) -> dict[str, Any]:
    """
    Execute Part A of the concept paper's ML workflow:
    1. Preprocessing + stratified split + SMOTE on train set
    2. Cross-validated XGBoost hyperparameter tuning
    3. Held-out evaluation vs Logistic Regression baseline
    4. SHAP TreeExplainer + global feature rankings
    5. Versioned serialization for FastAPI serving
    """
    splits = prepare_training_data(df, test_size=0.20, random_state=random_state)

    cv_folds = min(5, max(2, int(np.min(np.bincount(splits.y_train_balanced)))))
    cv = StratifiedKFold(n_splits=cv_folds, shuffle=True, random_state=random_state)

    param_grid = {
        "n_estimators": [80, 140],
        "max_depth": [3, 5],
        "learning_rate": [0.05, 0.12],
        "subsample": [0.85],
        "colsample_bytree": [0.85],
    }

    best_score = -1.0
    best_params: dict[str, Any] = {}
    keys = list(param_grid.keys())

    for values in product(*(param_grid[k] for k in keys)):
        params = dict(zip(keys, values))
        fold_aucs: list[float] = []
        for train_idx, val_idx in cv.split(splits.x_train_balanced, splits.y_train_balanced):
            fold_model = XGBClassifier(
                objective="binary:logistic",
                eval_metric="logloss",
                random_state=random_state,
                n_jobs=1,
                **params,
            )
            fold_model.fit(splits.x_train_balanced[train_idx], splits.y_train_balanced[train_idx])
            val_probs = fold_model.predict_proba(splits.x_train_balanced[val_idx])[:, 1]
            fold_aucs.append(float(roc_auc_score(splits.y_train_balanced[val_idx], val_probs)))

        mean_auc = float(np.mean(fold_aucs))
        if mean_auc > best_score:
            best_score = mean_auc
            best_params = params

    best_xgb = XGBClassifier(
        objective="binary:logistic",
        eval_metric="logloss",
        random_state=random_state,
        n_jobs=1,
        **best_params,
    )
    best_xgb.fit(splits.x_train_balanced, splits.y_train_balanced)

    baseline_lr = LogisticRegression(max_iter=1000, random_state=random_state)
    baseline_lr.fit(splits.x_train_balanced, splits.y_train_balanced)

    xgb_metrics = _evaluate_binary_classifier(best_xgb, splits.x_test, splits.y_test)
    xgb_metrics["best_params"] = best_params
    xgb_metrics["cv_roc_auc"] = round(best_score, 4)
    lr_metrics = _evaluate_binary_classifier(baseline_lr, splits.x_test, splits.y_test)

    explainer = build_shap_explainer(best_xgb)
    global_shap = compute_global_shap_summary(
        explainer=explainer,
        x_reference=splits.x_test,
        transformed_feature_names=splits.transformed_feature_names,
    )

    trained_at = datetime.now(timezone.utc).isoformat()
    version_tag = datetime.now(timezone.utc).strftime("%Y%m%d%H%M%S")
    prefix = "xgb-dev" if dataset_source == "synthetic_dev" else "xgb-sadaco"
    model_version = f"{prefix}-{version_tag}"

    target_root = artifacts_dir or settings.artifacts_path
    target_root.mkdir(parents=True, exist_ok=True)
    bundle_path = target_root / f"{model_version}.joblib"
    metadata_path = target_root / f"{model_version}.json"
    active_pointer_path = target_root / "active.json"

    bundle = {
        "model_version": model_version,
        "dataset_source": dataset_source,
        "is_synthetic_dev": dataset_source == "synthetic_dev",
        "preprocessor": splits.preprocessor,
        "xgb_model": best_xgb,
        "baseline_lr": baseline_lr,
        "transformed_feature_names": splits.transformed_feature_names,
        "feature_schema": ALL_FEATURES,
        "trained_at": trained_at,
    }
    joblib.dump(bundle, bundle_path)

    metadata = {
        "model_version": model_version,
        "dataset_source": dataset_source,
        "is_synthetic_dev": dataset_source == "synthetic_dev",
        "training_samples": splits.raw_train_count,
        "test_samples": splits.raw_test_count,
        "smote_applied": splits.smote_applied,
        "xgboost_metrics": xgb_metrics,
        "logistic_regression_metrics": lr_metrics,
        "global_shap": global_shap,
        "feature_schema": ALL_FEATURES,
        "artifact_path": str(bundle_path),
        "trained_at": trained_at,
    }

    metadata_path.write_text(json.dumps(metadata, indent=2), encoding="utf-8")
    active_pointer_path.write_text(
        json.dumps({"model_version": model_version, "bundle_path": str(bundle_path), "metadata_path": str(metadata_path)}, indent=2),
        encoding="utf-8",
    )

    return metadata


def load_active_bundle(artifacts_dir: Path | None = None) -> tuple[dict[str, Any], dict[str, Any]] | None:
    target_root = artifacts_dir or settings.artifacts_path
    active_pointer_path = target_root / "active.json"
    if not active_pointer_path.exists():
        return None

    pointer = json.loads(active_pointer_path.read_text(encoding="utf-8"))
    bundle_path = Path(pointer["bundle_path"])
    metadata_path = Path(pointer["metadata_path"])
    if not bundle_path.exists() or not metadata_path.exists():
        return None

    bundle = joblib.load(bundle_path)
    metadata = json.loads(metadata_path.read_text(encoding="utf-8"))
    return bundle, metadata
