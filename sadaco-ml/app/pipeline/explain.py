from __future__ import annotations

from typing import Any

import numpy as np
import shap

from app.pipeline.preprocess import (
    ALL_FEATURES,
    FEATURE_LABELS,
    map_transformed_to_base_feature,
)


def build_shap_explainer(xgb_model: Any) -> shap.TreeExplainer:
    return shap.TreeExplainer(xgb_model)


def _extract_positive_class_shap(raw_values: Any) -> np.ndarray:
    arr = np.asarray(raw_values)
    if arr.ndim == 3:
        return arr[:, :, 1]
    return arr


def _extract_base_value(expected_value: Any) -> float:
    if isinstance(expected_value, (list, tuple, np.ndarray)):
        arr = np.asarray(expected_value).ravel()
        return float(arr[-1])
    return float(expected_value)


def compute_global_shap_summary(
    explainer: shap.TreeExplainer,
    x_reference: np.ndarray,
    transformed_feature_names: list[str],
) -> list[dict[str, Any]]:
    """Aggregate mean |SHAP| back to human-readable base cooperative features."""
    shap_matrix = _extract_positive_class_shap(explainer.shap_values(x_reference))

    grouped_abs: dict[str, np.ndarray] = {feat: np.zeros(shap_matrix.shape[0]) for feat in ALL_FEATURES}
    for idx, t_name in enumerate(transformed_feature_names):
        base = map_transformed_to_base_feature(t_name)
        if base in grouped_abs:
            grouped_abs[base] += shap_matrix[:, idx]

    ranking = []
    for feat, vec in grouped_abs.items():
        importance = float(np.mean(np.abs(vec)))
        ranking.append(
            {
                "feature": feat,
                "label": FEATURE_LABELS.get(feat, feat),
                "mean_abs_shap": round(importance, 6),
            }
        )

    ranking.sort(key=lambda item: item["mean_abs_shap"], reverse=True)
    return ranking


def compute_local_shap_explanation(
    explainer: shap.TreeExplainer,
    x_single: np.ndarray,
    transformed_feature_names: list[str],
    raw_borrower_record: dict[str, Any],
) -> tuple[float, list[dict[str, Any]]]:
    """Compute per-borrower SHAP factor effects aggregated to readable base features."""
    shap_matrix = _extract_positive_class_shap(explainer.shap_values(x_single))
    row_values = shap_matrix[0]
    base_value = round(_extract_base_value(explainer.expected_value), 6)

    grouped: dict[str, float] = {feat: 0.0 for feat in ALL_FEATURES}
    for idx, t_name in enumerate(transformed_feature_names):
        base = map_transformed_to_base_feature(t_name)
        if base in grouped:
            grouped[base] += float(row_values[idx])

    factors: list[dict[str, Any]] = []
    for feat, val in grouped.items():
        rounded = round(val, 6)
        direction = "increases_risk" if rounded > 0.0001 else ("decreases_risk" if rounded < -0.0001 else "neutral")
        factors.append(
            {
                "feature": feat,
                "label": FEATURE_LABELS.get(feat, feat),
                "raw_value": raw_borrower_record.get(feat),
                "shap_value": rounded,
                "abs_shap": round(abs(rounded), 6),
                "direction": direction,
            }
        )

    factors.sort(key=lambda item: item["abs_shap"], reverse=True)
    return base_value, factors
