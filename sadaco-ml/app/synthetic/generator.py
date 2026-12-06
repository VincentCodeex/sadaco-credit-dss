"""
DEVELOPMENT & TESTING ONLY — Synthetic SADACO Borrower Dataset Generator.

IMPORTANT:
- This module exists strictly for development, pipeline validation, and automated testing
  when SADACO's real historical borrower/loan/repayment records are not yet imported.
- Never present synthetic metrics as real SADACO empirical findings.
- Once real SADACO historical records are available, pass them directly to POST /retrain
  or `python -m app.train_cli --csv path/to/sadaco_historical.csv`.
"""

from __future__ import annotations

import numpy as np
import pandas as pd


def generate_synthetic_sadaco_dataset(
    n_samples: int = 600,
    random_state: int = 42,
) -> pd.DataFrame:
    """Generate a realistic imbalanced agricultural cooperative credit dataset for dev/testing."""
    rng = np.random.default_rng(random_state)

    loan_types = rng.choice(["microfinance", "agricultural", "relod"], size=n_samples, p=[0.40, 0.42, 0.18])
    land_tenures = rng.choice(["owned", "tenant", "leased", "shared"], size=n_samples, p=[0.45, 0.25, 0.18, 0.12])

    cbu_balance = np.round(rng.lognormal(mean=8.8, sigma=0.75, size=n_samples), 2)
    savings_balance = np.round(rng.lognormal(mean=8.1, sigma=0.90, size=n_samples), 2)
    share_capital_balance = np.round(rng.uniform(1000.0, 25000.0, size=n_samples), 2)
    farm_size_ha = np.round(rng.uniform(0.5, 6.5, size=n_samples), 2)
    monthly_income = np.round(rng.uniform(8000.0, 55000.0, size=n_samples), 2)
    outside_loans_balance = np.where(
        rng.random(n_samples) < 0.35,
        np.round(rng.uniform(2000.0, 45000.0, size=n_samples), 2),
        0.0,
    )
    liabilities = np.round(outside_loans_balance + rng.uniform(0.0, 12000.0, size=n_samples), 2)
    loan_cycle = rng.integers(0, 6, size=n_samples)
    past_completed_loans = np.maximum(0, loan_cycle - rng.integers(0, 2, size=n_samples))
    past_late_payments = rng.poisson(lam=0.85, size=n_samples)
    requested_amount = np.round(rng.uniform(5000.0, 80000.0, size=n_samples), 2)
    term_months = rng.choice([4, 6, 9, 12, 18], size=n_samples, p=[0.15, 0.35, 0.15, 0.28, 0.07])

    debt_to_income_ratio = np.round(liabilities / np.maximum(monthly_income * 6.0, 1.0), 4)

    # Underlying risk log-odds reflecting real cooperative credit risk drivers
    tenure_risk = np.where(land_tenures == "owned", -0.55, np.where(land_tenures == "leased", 0.15, 0.45))
    product_risk = np.where(loan_types == "relod", -0.70, np.where(loan_types == "agricultural", 0.15, 0.25))

    logits = (
        -1.35
        + 0.85 * past_late_payments
        + 2.40 * debt_to_income_ratio
        + 0.000022 * requested_amount
        + 0.000035 * outside_loans_balance
        - 0.00009 * cbu_balance
        - 0.00005 * savings_balance
        - 0.40 * past_completed_loans
        - 0.000035 * monthly_income
        + tenure_risk
        + product_risk
        + rng.normal(0.0, 0.45, size=n_samples)
    )

    probs = 1.0 / (1.0 + np.exp(-logits))
    defaulted = (probs >= 0.50).astype(int)

    df = pd.DataFrame(
        {
            "cbu_balance": cbu_balance,
            "savings_balance": savings_balance,
            "share_capital_balance": share_capital_balance,
            "monthly_income": monthly_income,
            "liabilities": liabilities,
            "outside_loans_balance": outside_loans_balance,
            "farm_size_ha": farm_size_ha,
            "loan_cycle": loan_cycle,
            "past_completed_loans": past_completed_loans,
            "past_late_payments": past_late_payments,
            "requested_amount": requested_amount,
            "term_months": term_months,
            "debt_to_income_ratio": debt_to_income_ratio,
            "land_tenure": land_tenures,
            "loan_type": loan_types,
            "defaulted": defaulted,
        }
    )

    # Inject ~3% missingness in select non-target fields to exercise imputation pipeline
    for col in ["savings_balance", "farm_size_ha", "land_tenure"]:
        mask = rng.random(n_samples) < 0.03
        df.loc[mask, col] = np.nan

    return df
