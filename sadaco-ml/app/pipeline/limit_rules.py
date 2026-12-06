from __future__ import annotations

from typing import Any, Literal

from app.schemas import BorrowerFeatures, PolicyConfig


def classify_risk_level(
    default_probability: float,
    thresholds: dict[str, float],
) -> Literal["low", "medium", "high"]:
    low_max = float(thresholds.get("low_max", 0.30))
    medium_max = float(thresholds.get("medium_max", 0.60))

    if default_probability <= low_max:
        return "low"
    if default_probability <= medium_max:
        return "medium"
    return "high"


def resolve_cycle_cap(loan_cycle: int, cycle_rules: dict[str, float], fallback_max: float) -> float:
    next_cycle = max(1, loan_cycle + 1)
    if str(next_cycle) in cycle_rules:
        return float(cycle_rules[str(next_cycle)])
    if next_cycle >= 4 and "4+" in cycle_rules:
        return float(cycle_rules["4+"])
    if cycle_rules:
        return float(max(cycle_rules.values()))
    return fallback_max


def compute_recommended_loan_limit(
    borrower: BorrowerFeatures,
    policy: PolicyConfig,
    risk_level: Literal["low", "medium", "high"],
) -> tuple[float, dict[str, Any]]:
    """
    Derive Recommended Loan Limit from XGBoost risk tier + SADACO configurable lending policies:
    - CBU/Deposit capacity (RELOD uses Share Capital + CBU + Savings; others use CBU * cbu_multiplier)
    - Loan cycle ceiling from configurable cycle_rules
    - Risk-tier adjustment multiplier (low / medium / high)
    - Clamped within configured product [min_amount, max_amount]
    """
    loan_type = borrower.loan_type.lower().strip()
    if loan_type == "relod":
        deposit_base = borrower.share_capital_balance + borrower.cbu_balance + borrower.savings_balance
        cbu_cap = round(deposit_base * policy.cbu_multiplier, 2)
    else:
        cbu_cap = round(borrower.cbu_balance * policy.cbu_multiplier, 2)

    cycle_cap = round(resolve_cycle_cap(borrower.loan_cycle, policy.cycle_rules, policy.max_amount), 2)
    policy_base_cap = min(cap for cap in [cbu_cap, cycle_cap, policy.max_amount] if cap >= 0)

    risk_multiplier = float(policy.risk_limit_multipliers.get(risk_level, 0.75))
    risk_adjusted = round(policy_base_cap * risk_multiplier, 2)

    if risk_adjusted <= 0:
        recommended = 0.0
    else:
        recommended = round(min(policy.max_amount, max(policy.min_amount, risk_adjusted)), 2)

    breakdown = {
        "loan_type": loan_type,
        "cbu_balance": borrower.cbu_balance,
        "cbu_multiplier": policy.cbu_multiplier,
        "cbu_based_cap": cbu_cap,
        "loan_cycle": borrower.loan_cycle,
        "cycle_based_cap": cycle_cap,
        "product_max_amount": policy.max_amount,
        "policy_base_cap": policy_base_cap,
        "risk_level": risk_level,
        "risk_multiplier": risk_multiplier,
        "recommended_loan_limit": recommended,
    }

    return recommended, breakdown
