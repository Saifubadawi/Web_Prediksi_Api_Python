import secrets

from fastapi import Depends, FastAPI, Header, HTTPException, Request, status
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

import config
from schemas import (
    BatchPredictRequest,
    HealthResponse,
    PredictRequest,
    PredictionBatchResponse,
    PredictionResult,
    ShapResponse,
)
from services import model_service, shap_service

app = FastAPI(
    title="EMKL Import Delay Risk Prediction API",
    version="0.1.0",
    description="API prediksi risiko keterlambatan pengeluaran barang impor.",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=config.ALLOWED_ORIGINS,
    allow_methods=["GET", "POST"],
    allow_headers=["Content-Type", "X-API-Token"],
)


def verifikasi_token(
    x_api_token: str | None = Header(default=None, alias="X-API-Token"),
) -> None:
    if config.API_TOKEN and not (
        x_api_token and secrets.compare_digest(x_api_token, config.API_TOKEN)
    ):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Token API tidak valid.",
        )


@app.exception_handler(model_service.ModelUnavailableError)
async def handler_model_tidak_tersedia(
    request: Request,
    exc: model_service.ModelUnavailableError,
) -> JSONResponse:
    return JSONResponse(status_code=503, content={"detail": str(exc)})


@app.get("/health", response_model=HealthResponse)
def health() -> HealthResponse:
    return HealthResponse(
        model_ready=bool(model_service.daftar_model()),
        model_dir=str(config.MODEL_DIR),
        version=app.version,
    )


@app.post(
    "/predict",
    response_model=PredictionResult,
    dependencies=[Depends(verifikasi_token)],
)
def predict(payload: PredictRequest) -> PredictionResult:
    return model_service.prediksi(
        payload, payload.algorithm, config.PREDICTION_THRESHOLD
    )


@app.post(
    "/predict/batch",
    response_model=PredictionBatchResponse,
    dependencies=[Depends(verifikasi_token)],
)
def predict_batch(payload: BatchPredictRequest) -> PredictionBatchResponse:
    return PredictionBatchResponse(
        results=[
            model_service.prediksi(job, job.algorithm, config.PREDICTION_THRESHOLD)
            for job in payload.jobs
        ]
    )


@app.post(
    "/shap/local",
    response_model=ShapResponse,
    dependencies=[Depends(verifikasi_token)],
)
def shap_lokal(payload: PredictRequest) -> ShapResponse:
    return shap_service.penjelasan_lokal(payload, payload.algorithm)
