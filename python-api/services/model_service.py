from config import MODEL_DIR
from schemas import Algorithm, JobFeatures, PredictionResult
from services.preprocessing import FITUR, buat_fitur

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

    return joblib.load(_path_model(algorithm))


def matriks_fitur(job: JobFeatures):
    import pandas as pd

    fitur = buat_fitur(job)
    return pd.DataFrame([{nama: fitur[nama] for nama in FITUR}])


def prediksi(
    job: JobFeatures,
    algorithm: Algorithm,
    threshold: float,
) -> PredictionResult:
    if not model_tersedia(algorithm):
        raise ModelUnavailableError(
            f"Model {algorithm} belum tersedia di {MODEL_DIR}."
        )

    try:
        artefak = muat_artefak(algorithm)
        X = artefak["preprocessor"].transform(matriks_fitur(job))
        model = artefak["model"]
        probabilitas_kelas = model.predict_proba(X)[0]
        kelas = list(model.classes_)
        indeks = kelas.index(1) if 1 in kelas else len(kelas) - 1
        probabilitas = float(probabilitas_kelas[indeks])
    except Exception as exc:
        raise ModelUnavailableError(
            f"Artefak model {algorithm} tidak dapat digunakan: {exc}"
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
