# WebPrediksi (Laravel + FastAPI)

Aplikasi WebPrediksi untuk penelitian skripsi:
"Prediksi Risiko Keterlambatan Pengeluaran Barang Impor pada Perusahaan EMKL Menggunakan Random Forest dan XGBoost dengan Interpretasi SHAP serta Implementasi Dashboard Web."

## Komponen
- **Laravel (PHP)**: dashboard web, upload/input data, tampilan prediksi & SHAP.
- **FastAPI (Python)**: API prediksi (`/predict`, `/predict/batch`, `/shap/local`, `/health`).
- **Model ML**: artefak di `machine-learning/models/` (Random Forest & XGBoost).

## Prasyarat (Windows 11)
- PHP 8.3+ tersedia di `PATH` (Laragon/standalone). Cek: `php -v`
- Python 3.10+ tersedia. Cek: `python --version`
- Dependensi Laravel sudah terpasang (`vendor/`) dan `.env` sudah ada.
- (Opsional, sekali saja) Virtual environment Python proyek.

> Konfigurasi URL API Laravel ada di `.env` / `config/services.php` (`ML_API_URL=http://127.0.0.1:8001`). Port default: Laravel `8000`, FastAPI `8001`.

## Menjalankan dengan 1 perintah (disarankan)
1. Pastikan dependensi Python FastAPI sudah terpasang (sekali saja, lihat bagian bawah).
2. Klik dua kali **`start-webprediksi.bat`** (atau jalankan dari Command Prompt di folder proyek).
3. Script akan:
   - memeriksa PHP, Python, dan modul `fastapi`/`uvicorn`;
   - memeriksa port 8000/8001 dan mendeteksi server yang sudah aktif (tidak menjalankan duplikat);
   - menjalankan Laravel (`php artisan serve --host=127.0.0.1 --port=8000`) dan FastAPI (`python -m uvicorn main:app --host 127.0.0.1 --port 8001`) sebagai proses terpisah;
   - menunggu server siap dan memeriksa health.

### URL
- Aplikasi Laravel: http://127.0.0.1:8000
- API FastAPI: http://127.0.0.1:8001
- Dokumentasi API (Swagger): http://127.0.0.1:8001/docs
- Health API: http://127.0.0.1:8001/health

## Menghentikan
- Klik dua kali **`stop-webprediksi.bat`**.
- Script hanya menghentikan proses Laravel/FastAPI yang dicatat oleh WebPrediksi (PID di folder `.run/`). Proses PHP/Python lain tidak akan disentuh.

## Setup Python (sekali saja, bila dependensi belum ada)
Disarankan memakai virtual environment proyek agar tidak bentrok dengan Python lain.

```bat
python -m venv .venv
.venv\Scripts\activate
python -m pip install -r python-api\requirements.txt
```

Catatan:
- Script startup **tidak** menginstal ulang dependensi otomatis.
- Jika Anda memakai venv, letakkan di `.venv/` (atau `venv/` / `python-api/.venv/`) agar terdeteksi otomatis oleh `start-webprediksi.bat`.

## Menjalankan manual (alternatif)
Laravel:
```bat
php artisan serve --host=127.0.0.1 --port=8000
```

FastAPI (dari folder `python-api`):
```bat
cd python-api
python -m uvicorn main:app --host 127.0.0.1 --port 8001
```

## Troubleshooting
- **PHP/Python tidak ditemukan**: pastikan sudah terpasang dan masuk `PATH`, lalu buka terminal baru.
- **Dependensi FastAPI/Uvicorn belum terinstal**: aktifkan venv lalu jalankan `python -m pip install -r python-api\requirements.txt`.
- **Port 8000/8001 sudah dipakai**: tutup aplikasi yang memakai port tersebut, atau pastikan itu memang server WebPrediksi yang sudah berjalan (script akan mendeteksi dan tidak menduplikasi).
- **FastAPI health `model_ready: false`**: pastikan artefak model ada di `machine-learning/models/` (`random_forest.joblib`, `xgboost.joblib`).
- **Laravel tidak bisa memanggil API**: cek `ML_API_URL` di `.env` (harus `http://127.0.0.1:8001` untuk lokal) dan pastikan FastAPI aktif.

## Catatan
- Jangan mengubah kode prediksi/database saat troubleshooting startup.
- Folder `.run/` menyimpan PID server milik aplikasi (dibuat otomatis).
