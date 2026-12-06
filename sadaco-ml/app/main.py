from __future__ import annotations

import secrets
from typing import Any

import pandas as pd
from fastapi import Depends, FastAPI, Header, HTTPException, status

from app.config import settings
from app.pipeline.explain import build_shap_explainer, compute_local_shap_explanation
from app.pipeline.limit_rules import classify_risk_level, compute_recommended_loan_limit
from app.pipeline.preprocess import prepare_single_row
from app.pipeline.train import load_active_bundle, train_and_save_model
from app.schemas import PredictRequest, PredictResponse, RetrainRequest, RetrainResponse, ShapFactor
from app.synthetic.generator import generate_synthetic_sadaco_dataset

app = FastAPI(
    title="SADACO Lending DSS ML Service (Internal Only)",
    version="1.0.0",
    description="XGBoost Credit Risk Prediction + SHAP Explainability service consumed exclusively by Laravel.",
)


def verify_internal_api_key(x_internal_api_key: str | None = Header(default=None)) -> None:
    expected = settings.ml_service_api_key
    if not expected or not x_internal_api_key or not secrets.compare_digest(x_internal_api_key, expected):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Unauthorized: valid X-Internal-API-Key header required.",
        )


def _ensure_active_model() -> tuple[dict[str, Any], dict[str, Any]]:
    loaded = load_active_bundle()
    if loaded is None:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="No trained XGBoost model artifact is currently loaded. Trigger POST /retrain first.",
        )
    return loaded


@app.get("/health")
def health() -> dict[str, Any]:
    loaded = load_active_bundle()
    return {
        "status": "ok",
        "service": "sadaco-ml",
        "model_loaded": loaded is not None,
        "active_model_version": loaded[1]["model_version"] if loaded else None,
    }


@app.get("/metrics", dependencies=[Depends(verify_internal_api_key)])
def get_metrics() -> dict[str, Any]:
    _, metadata = _ensure_active_model()
    return metadata


@app.post("/predict", response_model=PredictResponse, dependencies=[Depends(verify_internal_api_key)])
def predict(payload: PredictRequest) -> PredictResponse:
    bundle, _ = _ensure_active_model()

    borrower_dict = payload.borrower.model_dump()
    if borrower_dict.get("debt_to_income_ratio") is None:
        borrower_dict["debt_to_income_ratio"] = round(
            borrower_dict["liabilities"] / max(borrower_dict["monthly_income"] * 6.0, 1.0), 4
        )

    x_raw_df = prepare_single_row(borrower_dict)
    x_proc = bundle["preprocessor"].transform(x_raw_df)

    xgb_model = bundle["xgb_model"]
    default_prob = round(float(xgb_model.predict_proba(x_proc)[0][1]), 6)

    risk_level = classify_risk_level(default_prob, payload.policy.risk_probability_thresholds)
    recommended_limit, breakdown = compute_recommended_loan_limit(payload.borrower, payload.policy, risk_level)

    explainer = build_shap_explainer(xgb_model)
    base_value, shap_factors = compute_local_shap_explanation(
        explainer=explainer,
        x_single=x_proc,
        transformed_feature_names=bundle["transformed_feature_names"],
        raw_borrower_record=borrower_dict,
    )

    return PredictResponse(
        model_version=bundle["model_version"],
        dataset_source=bundle["dataset_source"],
        is_synthetic_dev=bool(bundle["is_synthetic_dev"]),
        default_probability=default_prob,
        risk_level=risk_level,
        recommended_loan_limit=recommended_limit,
        limit_rule_breakdown=breakdown,
        shap_base_value=base_value,
        shap_values=[ShapFactor(**factor) for factor in shap_factors],
    )


@app.post("/retrain", response_model=RetrainResponse, dependencies=[Depends(verify_internal_api_key)])
def retrain(payload: RetrainRequest) -> RetrainResponse:
    if payload.use_synthetic_dev or payload.dataset_source == "synthetic_dev":
        df = generate_synthetic_sadaco_dataset(n_samples=payload.synthetic_samples)
        source = "synthetic_dev"
    else:
        if not payload.records or len(payload.records) < 30:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail="At least 30 historical repayment records are required to train on SADACO data (or explicitly set use_synthetic_dev=true for development testing).",
            )
        df = pd.DataFrame(payload.records)
        source = "sadaco_historical"

    try:
        metadata = train_and_save_model(df, dataset_source=source)
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_422_UNPROCESSABLE_ENTITY, detail=str(exc)) from exc

    return RetrainResponse(**metadata)
