import os
from pathlib import Path

from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent
load_dotenv(BASE_DIR / ".env")

_api_token = os.getenv("ML_API_TOKEN", "")
API_TOKEN = _api_token.strip()

_model_dir = Path(
    os.getenv("MODEL_DIR", str(BASE_DIR.parent / "machine-learning" / "models"))
)
MODEL_DIR = _model_dir if _model_dir.is_absolute() else (BASE_DIR / _model_dir).resolve()

API_HOST = os.getenv("ML_API_HOST", "127.0.0.1")
API_PORT = int(os.getenv("ML_API_PORT", "8001"))

PREDICTION_THRESHOLD = float(os.getenv("PREDICTION_THRESHOLD", "0.5"))

ALLOWED_ORIGINS = [
    origin.strip()
    for origin in os.getenv(
        "ALLOWED_ORIGINS", "http://127.0.0.1:8000,http://localhost:8000"
    ).split(",")
    if origin.strip()
]
