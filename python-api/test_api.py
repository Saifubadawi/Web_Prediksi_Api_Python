from fastapi.testclient import TestClient

import main
from schemas import PredictRequest
from services.preprocessing import buat_fitur

client = TestClient(main.app)


def payload(**perubahan):
    data = {
        "id_job": "IMP-API-001",
        "tgl_sandar": "2026-01-01",
        "tgl_pib": "2026-01-05",
        "jenis_barang": "Elektronik",
        "kode_importir": "IMP001",
        "pelayaran": "Pelayaran A",
        "pelabuhan": "Tanjung Priok",
        "jumlah_kontainer": 2,
        "jenis_kontainer": "20ft",
        "algorithm": "random_forest",
    }
    data.update(perubahan)
    return data


def test_health_menampilkan_status_model():
    response = client.get("/health")

    assert response.status_code == 200
    data = response.json()
    assert data["status"] == "ok"
    assert data["model_ready"] is False
    assert data["version"] == "0.1.0"


def test_prediksi_tanpa_model_mengembalikan_503():
    response = client.post("/predict", json=payload())

    assert response.status_code == 503
    assert "belum tersedia" in response.json()["detail"]


def test_prediksi_batch_tanpa_model_mengembalikan_503():
    response = client.post("/predict/batch", json={"jobs": [payload()]})

    assert response.status_code == 503
    assert "belum tersedia" in response.json()["detail"]


def test_shap_tanpa_model_mengembalikan_503():
    response = client.post("/shap/local", json=payload())

    assert response.status_code == 503
    assert "belum tersedia" in response.json()["detail"]


def test_validasi_jumlah_kontainer():
    response = client.post("/predict", json=payload(jumlah_kontainer=0))

    assert response.status_code == 422


def test_validasi_urutan_tanggal():
    response = client.post(
        "/predict", json=payload(tgl_sandar="2026-01-05", tgl_pib="2026-01-01")
    )

    assert response.status_code == 422


def test_validasi_kolom_wajib():
    data = payload()
    data.pop("jenis_barang")

    response = client.post("/predict", json=data)

    assert response.status_code == 422


def test_validasi_algoritma():
    response = client.post("/predict", json=payload(algorithm="lstm"))

    assert response.status_code == 422


def test_token_diperiksa_bila_diatur(monkeypatch):
    monkeypatch.setattr(main.config, "API_TOKEN", "rahasia")

    ditolak = client.post(
        "/predict", json=payload(), headers={"X-API-Token": "salah"}
    )
    assert ditolak.status_code == 401

    diterima = client.post(
        "/predict", json=payload(), headers={"X-API-Token": "rahasia"}
    )
    assert diterima.status_code == 503


def test_fitur_turunan_dihitung_dari_tanggal():
    fitur = buat_fitur(PredictRequest(**payload()))

    assert fitur["jeda_sandar_pib"] == 4
    assert fitur["hari_pib"] == 5
    assert fitur["bulan_pib"] == 1
