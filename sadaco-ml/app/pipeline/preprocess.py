from __future__ import annotations

from dataclasses import dataclass
from typing import Any

import numpy as np
import pandas as pd
from imblearn.over_sampling import SMOTE
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler

NUMERIC_FEATURES: list[str] = [
    "cbu_balance",
    "savings_balance",
    "share_capital_balance",
    "monthly_income",
    "liabilities",
    "outside_loans_balance",
    "farm_size_ha",
    "loan_cycle",
    "past_completed_loans",
    "past_late_payments",
    "requested_amount",
    "term_months",
    "debt_to_income_ratio",
]

CATEGORICAL_FEATURES: list[str] = [
    "land_tenure",
    "loan_type",
]

ALL_FEATURES: list[str] = NUMERIC_FEATURES + CATEGORICAL_FEATURES
TARGET_COLUMN: str = "defaulted"

FEATURE_LABELS: dict[str, str] = {
    "cbu_balance": "Capital Build-Up (CBU)",
    "savings_balance": "Savings Balance",
    "share_capital_balance": "Share Capital",
    "monthly_income": "Monthly Income",
    "liabilities": "Total Liabilities",
    "outside_loans_balance": "Declared Outside Loans",
    "farm_size_ha": "Farm Size (Hectares)",
    "loan_cycle": "Loan Cycle",
    "past_completed_loans": "Completed Past Loans",
    "past_late_payments": "Past Late Payments",
    "requested_amount": "Requested Loan Amount",
    "term_months": "Repayment Term (Months)",
    "debt_to_income_ratio": "Debt-to-Income Ratio",
    "land_tenure": "Land Tenure",
    "loan_type": "Loan Type",
}


@dataclass
class PreparedSplits:
    x_train_balanced: np.ndarray
    y_train_balanced: np.ndarray
    x_test: np.ndarray
    y_test: np.ndarray
    preprocessor: ColumnTransformer
    transformed_feature_names: list[str]
    smote_applied: bool
    raw_train_count: int
    raw_test_count: int


def normalize_dataframe(df: pd.DataFrame) -> pd.DataFrame:
    """Clean column types and compute derived debt_to_income_ratio if absent."""
    cleaned = df.copy()

    for col in NUMERIC_FEATURES:
        if col not in cleaned.columns:
            cleaned[col] = np.nan
        cleaned[col] = pd.to_numeric(cleaned[col], errors="coerce")

    for col in CATEGORICAL_FEATURES:
        if col not in cleaned.columns:
            cleaned[col] = "unknown"
        cleaned[col] = cleaned[col].astype("object")

    missing_dti = cleaned["debt_to_income_ratio"].isna()
    if missing_dti.any():
        income = cleaned["monthly_income"].fillna(0.0)
        liabilities = cleaned["liabilities"].fillna(0.0)
        cleaned.loc[missing_dti, "debt_to_income_ratio"] = np.round(
            liabilities / np.maximum(income * 6.0, 1.0), 4
        )

    return cleaned


def build_preprocessor() -> ColumnTransformer:
    numeric_pipeline = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="median")),
            ("scaler", StandardScaler()),
        ]
    )

    categorical_pipeline = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="most_frequent")),
            ("encoder", OneHotEncoder(handle_unknown="ignore", sparse_output=False)),
        ]
    )

    return ColumnTransformer(
        transformers=[
            ("num", numeric_pipeline, NUMERIC_FEATURES),
            ("cat", categorical_pipeline, CATEGORICAL_FEATURES),
        ],
        remainder="drop",
    )


def prepare_training_data(
    raw_df: pd.DataFrame,
    test_size: float = 0.20,
    random_state: int = 42,
) -> PreparedSplits:
    """Part A preprocessing: clean, stratified split, encode/impute, then SMOTE on train split only."""
    if TARGET_COLUMN not in raw_df.columns:
        raise ValueError(f"Training dataset must contain target column '{TARGET_COLUMN}'.")

    df = normalize_dataframe(raw_df)
    df = df.dropna(subset=[TARGET_COLUMN]).copy()
    df[TARGET_COLUMN] = df[TARGET_COLUMN].astype(int)

    if df[TARGET_COLUMN].nunique() < 2:
        raise ValueError("Training dataset must contain both paid (0) and defaulted (1) loan outcomes.")

    x = df[ALL_FEATURES]
    y = df[TARGET_COLUMN].to_numpy()

    x_train_raw, x_test_raw, y_train, y_test = train_test_split(
        x,
        y,
        test_size=test_size,
        stratify=y,
        random_state=random_state,
    )

    preprocessor = build_preprocessor()
    x_train_proc = preprocessor.fit_transform(x_train_raw)
    x_test_proc = preprocessor.transform(x_test_raw)

    feature_names = _extract_transformed_feature_names(preprocessor)

    # Apply SMOTE strictly on the training split to address class imbalance and stabilize SHAP
    minority_count = int(min(np.sum(y_train == 0), np.sum(y_train == 1)))
    smote_applied = False
    if minority_count >= 2:
        k_neighbors = min(5, minority_count - 1)
        smote = SMOTE(random_state=random_state, k_neighbors=k_neighbors)
        x_train_bal, y_train_bal = smote.fit_resample(x_train_proc, y_train)
        smote_applied = True
    else:
        x_train_bal, y_train_bal = x_train_proc, y_train

    return PreparedSplits(
        x_train_balanced=np.asarray(x_train_bal, dtype=float),
        y_train_balanced=np.asarray(y_train_bal, dtype=int),
        x_test=np.asarray(x_test_proc, dtype=float),
        y_test=np.asarray(y_test, dtype=int),
        preprocessor=preprocessor,
        transformed_feature_names=feature_names,
        smote_applied=smote_applied,
        raw_train_count=len(y_train),
        raw_test_count=len(y_test),
    )


def prepare_single_row(record: dict[str, Any]) -> pd.DataFrame:
    df = normalize_dataframe(pd.DataFrame([record]))
    return df[ALL_FEATURES]


def _extract_transformed_feature_names(preprocessor: ColumnTransformer) -> list[str]:
    names: list[str] = list(NUMERIC_FEATURES)
    cat_encoder: OneHotEncoder = preprocessor.named_transformers_["cat"].named_steps["encoder"]
    cat_names = cat_encoder.get_feature_names_out(CATEGORICAL_FEATURES).tolist()
    names.extend(cat_names)
    return names


def map_transformed_to_base_feature(transformed_name: str) -> str:
    if transformed_name in NUMERIC_FEATURES:
        return transformed_name
    for cat in CATEGORICAL_FEATURES:
        if transformed_name.startswith(f"{cat}_"):
            return cat
    return transformed_name
