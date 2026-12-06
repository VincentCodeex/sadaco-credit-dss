from __future__ import annotations

import argparse
import json
import pandas as pd

from app.pipeline.train import train_and_save_model
from app.synthetic.generator import generate_synthetic_sadaco_dataset


def main() -> None:
    parser = argparse.ArgumentParser(description="Train SADACO XGBoost + SHAP Lending DSS model.")
    parser.add_argument("--csv", type=str, default=None, help="Path to real SADACO historical CSV dataset.")
    parser.add_argument("--synthetic-dev", action="store_true", help="Train on clearly labeled DEV-ONLY synthetic dataset.")
    parser.add_argument("--samples", type=int, default=600, help="Number of synthetic samples when --synthetic-dev is set.")
    args = parser.parse_args()

    if args.csv:
        df = pd.read_csv(args.csv)
        source = "sadaco_historical"
    elif args.synthetic_dev:
        df = generate_synthetic_sadaco_dataset(n_samples=args.samples)
        source = "synthetic_dev"
    else:
        raise SystemExit("Specify either --csv <path> (real SADACO data) or --synthetic-dev (development testing only).")

    metadata = train_and_save_model(df, dataset_source=source)
    print(json.dumps(metadata, indent=2))


if __name__ == "__main__":
    main()
