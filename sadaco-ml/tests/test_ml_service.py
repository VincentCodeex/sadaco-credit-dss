from __future__ import annotations

from pathlib import Path
from fastapi.testclient import TestClient

from app.config import settings
from app.main import app
from app.pipeline.limit_rules import compute_recommended_loan_limit
from app.schemas import BorrowerFeatures, PolicyConfig

client = TestClient(app)
API_HEADERS = {"X-Internal-API-Key": settings.ml_service_api_key}


def test_health_endpoint_is_accessible() -> None:
    response = client.get("/health")
    assert response.status_code == 200
    body = response.json()
    assert body["status"] == "ok"
    assert body["service"] == "sadaco-ml"


def test_protected_endpoints_reject_missing_or_invalid_internal_api_key() -> None:
    assert client.get("/metrics").status_code == 401
    assert client.get("/metrics", headers={"X-Internal-API-Key": "wrong-key"}).status_code == 401
    assert client.post("/predict", json={}).status_code == 401
    assert client.post("/retrain", json={"use_synthetic_dev": True}).status_code == 401


def test_policy_loan_limit_combines_risk_tier_cbu_and_cycle_rules() -> None:
    policy = PolicyConfig(
        min_amount=3000.0,
        max_amount=100000.0,
        cbu_multiplier=3.0,
        cycle_rules={"1": 25000.0, "2": 50000.0, "3": 75000.0, "4+": 100000.0},
        risk_limit_multipliers={"low": 1.0, "medium": 0.75, "high": 0.50},
    )
    borrower = BorrowerFeatures(
        cbu_balance=10000.0,
        savings_balance=4000.0,
        share_capital_balance=3000.0,
        monthly_income=25000.0,
        liabilities=2000.0,
        outside_loans_balance=0.0,
        farm_size_ha=2.0,
        loan_cycle=1,
        past_completed_loans=1,
        past_late_payments=0,
        requested_amount=25000.0,
        term_months=6,
        land_tenure="owned",
        loan_type="agricultural",
    )

    low_limit, low_breakdown = compute_recommended_loan_limit(borrower, policy, "low")
    high_limit, high_breakdown = compute_recommended_loan_limit(borrower, policy, "high")

    # CBU cap = 10k * 3 = 30k; cycle 2 cap = 50k -> base cap = 30k
    assert low_limit == 30000.0
    assert high_limit == 15000.0
    assert low_breakdown["policy_base_cap"] == 30000.0
    assert high_breakdown["risk_multiplier"] == 0.5


def test_retrain_metrics_and_predict_end_to_end(tmp_path: Path, monkeypatch) -> None:
    monkeypatch.setattr(settings, "ml_artifacts_dir", str(tmp_path))

    # Reject real historical retrain with too few records
    small_res = client.post(
        "/retrain",
        headers=API_HEADERS,
        json={"dataset_source": "sadaco_historical", "records": [{"cbu_balance": 1000, "defaulted": 0}]},
    )
    assert small_res.status_code == 422

    # Part A: Retrain on clearly labeled synthetic_dev dataset
    retrain_res = client.post(
        "/retrain",
        headers=API_HEADERS,
        json={"dataset_source": "synthetic_dev", "use_synthetic_dev": True, "synthetic_samples": 300},
    )
    assert retrain_res.status_code == 200
    train_data = retrain_res.json()
    assert train_data["dataset_source"] == "synthetic_dev"
    assert train_data["is_synthetic_dev"] is True
    assert train_data["smote_applied"] is True
    for metric in ("accuracy", "precision", "recall", "f1", "roc_auc"):
        assert metric in train_data["xgboost_metrics"]
        assert metric in train_data["logistic_regression_metrics"]
    assert len(train_data["global_shap"]) > 0

    # Metrics endpoint reflects active model
    metrics_res = client.get("/metrics", headers=API_HEADERS)
    assert metrics_res.status_code == 200
    assert metrics_res.json()["model_version"] == train_data["model_version"]

    # Part B: Predict + SHAP explanation for a verified borrower
    predict_res = client.post(
        "/predict",
        headers=API_HEADERS,
        json={
            "borrower": {
                "cbu_balance": 12000.0,
                "savings_balance": 6000.0,
                "share_capital_balance": 4000.0,
                "monthly_income": 32000.0,
                "liabilities": 2500.0,
                "outside_loans_balance": 0.0,
                "farm_size_ha": 2.5,
                "loan_cycle": 2,
                "past_completed_loans": 2,
                "past_late_payments": 0,
                "requested_amount": 20000.0,
                "term_months": 6,
                "land_tenure": "owned",
                "loan_type": "agricultural",
            },
            "policy": {
                "min_amount": 5000.0,
                "max_amount": 150000.0,
                "cbu_multiplier": 3.5,
                "cycle_rules": {"1": 25000.0, "2": 50000.0, "3": 100000.0, "4+": 150000.0},
                "risk_limit_multipliers": {"low": 1.0, "medium": 0.75, "high": 0.50},
                "risk_probability_thresholds": {"low_max": 0.30, "medium_max": 0.60},
            },
        },
    )
    assert predict_res.status_code == 200
    pred = predict_res.json()
    assert pred["advisory_only"] is True
    assert 0.0 <= pred["default_probability"] <= 1.0
    assert pred["risk_level"] in ("low", "medium", "high")
    assert pred["recommended_loan_limit"] > 0
    assert len(pred["shap_values"]) >= 10
    assert all("label" in f and "shap_value" in f and "direction" in f for f in pred["shap_values"])
