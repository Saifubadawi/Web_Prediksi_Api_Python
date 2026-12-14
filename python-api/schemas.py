from datetime import date
from typing import Literal

from pydantic import BaseModel, ConfigDict, Field, model_validator

Algorithm = Literal["random_forest", "xgboost"]


class JobFeatures(BaseModel):
    model_config = ConfigDict(populate_by_name=True, str_strip_whitespace=True)

    id_job: str = Field(min_length=1, max_length=50)
    tgl_sandar: date
    tgl_pib: date
    jenis_barang: str = Field(min_length=1, max_length=150)
    kode_importir: str = Field(min_length=1, max_length=100)
    pelayaran: str = Field(min_length=1, max_length=150)
    pelabuhan: str = Field(min_length=1, max_length=150)
    jumlah_kontainer: int = Field(ge=1)
    jenis_kontainer: str = Field(min_length=1, max_length=100)

    @model_validator(mode="after")
    def cek_urutan_tanggal(self) -> "JobFeatures":
        if self.tgl_pib < self.tgl_sandar:
            raise ValueError("tgl_pib tidak boleh sebelum tgl_sandar")
        return self


class PredictRequest(JobFeatures):
    algorithm: Algorithm = "random_forest"


class BatchPredictRequest(BaseModel):
    jobs: list[PredictRequest] = Field(min_length=1, max_length=1000)


class PredictionResult(BaseModel):
    id_job: str
    algorithm: Algorithm
    probability: float = Field(ge=0.0, le=1.0)
    predicted_class: bool
    threshold: float = Field(ge=0.0, le=1.0)
    model_version: str


class PredictionBatchResponse(BaseModel):
    results: list[PredictionResult]


class ShapItem(BaseModel):
    feature_name: str
    shap_value: float


class ShapResponse(BaseModel):
    id_job: str
    algorithm: Algorithm
    items: list[ShapItem]
    model_version: str


class HealthResponse(BaseModel):
    status: Literal["ok"] = "ok"
    model_ready: bool
    model_dir: str
    version: str
