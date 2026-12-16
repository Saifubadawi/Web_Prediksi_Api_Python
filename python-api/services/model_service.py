import logging

from config import MODEL_DIR
from schemas import Algorithm, JobFeatures, PredictionResult
from services.preprocessing import FITUR, buat_fitur

logger = logging.getLogger(__name__)

NAMA_FILE = {
    "random_forest": "random_forest.joblib",
    "xgboost": "xgboost.joblib",
}


class ModelUnavailableError(Exception):
    pass


def _path_model(algorithm: Algorithm):
    return MODEL_DIR / NAMA_FILE[algorithm]


def model_tersedia(algorithm: Algorithm) -> bool:
    return _path_model(algorithm).exists()


def daftar_model() -> list[str]:
    return [algorithm for algorithm in NAMA_FILE if model_tersedia(algorithm)]


def muat_artefak(algorithm: Algorithm):
    import joblib

    path = _path_model(algorithm)
    if not path.exists():
        raise ModelUnavailableError(
            f"Model {algorithm} belum tersedia di {path} (MODEL_DIR={MODEL_DIR})."
        )

    try:
        artefak = joblib.load(path)
    except Exception as exc:
        logger.exception("Gagal memuat artefak model %s dari %s", algorithm, path)
        raise ModelUnavailableError(
            f"Artefak model {algorithm} gagal dimuat dari {path}: {type(exc).__name__}: {exc}"
        ) from exc

    if not isinstance(artefak, dict):
        raise ModelUnavailableError(
            f"Artefak model {algorithm} tidak valid: diharapkan dict, dapat {type(artefak).__name__}."
        )

    model = artefak.get("model")
    preprocessor = artefak.get("preprocessor")
    if model is None or preprocessor is None:
        raise ModelUnavailableError(
            f"Artefak model {algorithm} tidak lengkap (model/preprocessor None). keys={list(artefak.keys())}"
        )

    fitur_artefak = artefak.get("features")
    if isinstance(fitur_artefak, (list, tuple)) and list(fitur_artefak) != list(FITUR):
        raise ModelUnavailableError(
            f"Artefak model {algorithm} tidak cocok dengan fitur API. "
            f"fitur_model={list(fitur_artefak)} fitur_api={list(FITUR)}"
        )

    return artefak


def matriks_fitur(job: JobFeatures):
    import pandas as pd

    fitur = buat_fitur(job)
    return pd.DataFrame([{nama: fitur[nama] for nama in FITUR}])


def prediksi(
    job: JobFeatures,
    algorithm: Algorithm,
    threshold: float,
) -> PredictionResult:
    artefak = muat_artefak(algorithm)

    try:
        matriks = matriks_fitur(job)
        X = artefak["preprocessor"].transform(matriks)
        model = artefak["model"]
        probabilitas_kelas = model.predict_proba(X)[0]
        kelas = list(model.classes_)
        indeks = kelas.index(1) if 1 in kelas else len(kelas) - 1
        probabilitas = float(probabilitas_kelas[indeks])
    except ModelUnavailableError:
        raise
    except Exception as exc:
        logger.exception("Gagal melakukan prediksi model %s", algorithm)
        raise ModelUnavailableError(
            f"Prediksi model {algorithm} gagal: {type(exc).__name__}: {exc}"
        ) from exc

    ambang = float(artefak.get("threshold", threshold))
    versi = str(artefak.get("version", "v1"))

    return PredictionResult(
        id_job=job.id_job,
        algorithm=algorithm,
        probability=probabilitas,
        predicted_class=probabilitas >= ambang,
        threshold=ambang,
        model_version=versi,
    )
