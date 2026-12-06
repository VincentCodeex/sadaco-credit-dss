from __future__ import annotations

from pathlib import Path
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8", extra="ignore")

    ml_service_host: str = "127.0.0.1"
    ml_service_port: int = 8001
    ml_service_api_key: str = "sadaco-internal-dev-key-change-me"
    ml_artifacts_dir: str = "artifacts"

    @property
    def artifacts_path(self) -> Path:
        path = Path(self.ml_artifacts_dir)
        if not path.is_absolute():
            path = Path(__file__).resolve().parent.parent / path
        path.mkdir(parents=True, exist_ok=True)
        return path


settings = Settings()
