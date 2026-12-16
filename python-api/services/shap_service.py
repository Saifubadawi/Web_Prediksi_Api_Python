import logging

from config import MODEL_DIR
from services.model_service import (
    ModelUnavailableError,
    matriks_fitur,
    model_tersedia,
    muat_artefak,
)
from schemas import Algorithm, JobFeatures, ShapItem, ShapResponse
from services.preprocessing import FITUR

logger = logging.getLogger(__name__)


def penjelasan_lokal(job: JobFeatures, algorithm: Algorithm) -> ShapResponse:
    if not model_tersedia(algorithm):
        raise ModelUnavailableError(
            f"Model {algorithm} belum tersedia di {MODEL_DIR}."
        )

    import numpy as np
    import shap

    try:
        artefak = muat_artefak(algorithm)
        preprocessor = artefak["preprocessor"]
        model = artefak["model"]
        X = preprocessor.transform(matriks_fitur(job))
        explainer = shap.TreeExplainer(model)
        mentah = explainer.shap_values(X, check_additivity=False)

        if isinstance(mentah, list):
            nilai = np.asarray(mentah[1] if len(mentah) > 1 else mentah[0])
        else:
            nilai = np.asarray(mentah)
            if nilai.ndim == 3:
                nilai = nilai[..., 1] if nilai.shape[-1] > 1 else nilai[..., 0]

        if nilai.ndim == 2:
            nilai = nilai[0]
        nilai = nilai.reshape(-1)

        try:
            nama_fitur = list(preprocessor.get_feature_names_out())
        except AttributeError:
            nama_fitur = list(FITUR)

        if len(nama_fitur) != len(nilai):
            nama_fitur = [f"fitur_{i + 1}" for i in range(len(nilai))]

        items = [
            ShapItem(feature_name=str(nama), shap_value=float(nilai[i]))
            for i, nama in enumerate(nama_fitur)
        ]
    except ModelUnavailableError:
        raise
    except Exception as exc:
        logger.exception("Perhitungan SHAP gagal untuk model %s", algorithm)
        raise ModelUnavailableError(
            f"Perhitungan SHAP untuk {algorithm} gagal: {type(exc).__name__}: {exc}"
        ) from exc

    return ShapResponse(
        id_job=job.id_job,
        algorithm=algorithm,
        items=items,
        model_version=str(artefak.get("version", "v1")),
    )
