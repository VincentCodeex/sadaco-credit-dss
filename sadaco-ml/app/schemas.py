from __future__ import annotations

from typing import Any, Literal
from pydantic import BaseModel, Field


class BorrowerFeatures(BaseModel):
    cbu_balance: float = Field(ge=0)
    savings_balance: float = Field(default=0.0, ge=0)
    share_capital_balance: float = Field(default=0.0, ge=0)
    monthly_income: float = Field(ge=0)
    liabilities: float = Field(default=0.0, ge=0)
    outside_loans_balance: float = Field(default=0.0, ge=0)
    farm_size_ha: float = Field(default=0.0, ge=0)
    loan_cycle: int = Field(default=0, ge=0)
    past_completed_loans: int = Field(default=0, ge=0)
    past_late_payments: int = Field(default=0, ge=0)
    requested_amount: float = Field(gt=0)
    term_months: int = Field(ge=1, le=120)
    debt_to_income_ratio: float | None = Field(default=None, ge=0)
    land_tenure: str = Field(default="owned")
    loan_type: str = Field(default="agricultural")


class PolicyConfig(BaseModel):
    min_amount: float = Field(default=1000.0, ge=0)
    max_amount: float = Field(default=100000.0, gt=0)
    cbu_multiplier: float = Field(default=3.0, ge=0)
    cycle_rules: dict[str, float] = Field(
        default_factory=lambda: {"1": 15000.0, "2": 30000.0, "3": 50000.0, "4+": 100000.0}
    )
    risk_limit_multipliers: dict[str, float] = Field(
        default_factory=lambda: {"low": 1.0, "medium": 0.75, "high": 0.50}
    )
    risk_probability_thresholds: dict[str, float] = Field(
        default_factory=lambda: {"low_max": 0.30, "medium_max": 0.60}
    )


class PredictRequest(BaseModel):
    borrower: BorrowerFeatures
    policy: PolicyConfig = Field(default_factory=PolicyConfig)


class ShapFactor(BaseModel):
    feature: str
    label: str
    raw_value: Any
    shap_value: float
    abs_shap: float
    direction: Literal["increases_risk", "decreases_risk", "neutral"]


class PredictResponse(BaseModel):
    model_version: str
    dataset_source: str
    is_synthetic_dev: bool
    advisory_only: bool = True
    advisory_notice: str = (
        "Decision support only. Final loan approval or rejection remains with authorized SADACO personnel."
    )
    default_probability: float
    risk_level: Literal["low", "medium", "high"]
    recommended_loan_limit: float
    limit_rule_breakdown: dict[str, Any]
    shap_base_value: float
    shap_values: list[ShapFactor]


class RetrainRequest(BaseModel):
    dataset_source: Literal["sadaco_historical", "synthetic_dev"] = "sadaco_historical"
    records: list[dict[str, Any]] | None = None
    use_synthetic_dev: bool = False
    synthetic_samples: int = Field(default=600, ge=100, le=5000)


class RetrainResponse(BaseModel):
    model_version: str
    dataset_source: str
    is_synthetic_dev: bool
    training_samples: int
    test_samples: int
    smote_applied: bool
    xgboost_metrics: dict[str, Any]
    logistic_regression_metrics: dict[str, Any]
    global_shap: list[dict[str, Any]]
    feature_schema: list[str]
    artifact_path: str
    trained_at: str
