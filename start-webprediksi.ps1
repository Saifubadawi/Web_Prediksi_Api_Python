$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
if (-not (Test-Path (Join-Path $Root 'artisan'))) { $Root = $PSScriptRoot }
$RunDir = Join-Path $Root '.run'
$LaravelPidFile = Join-Path $RunDir 'laravel.pid'
$ApiPidFile = Join-Path $RunDir 'fastapi.pid'
$LaravelPort = 8000
$ApiPort = 8001
$LaravelUrl = "http://127.0.0.1:$LaravelPort"
$ApiUrl = "http://127.0.0.1:$ApiPort"

function Write-Info($m){ Write-Host "[INFO] $m" -ForegroundColor Cyan }
function Write-Ok($m){ Write-Host "[OK]   $m" -ForegroundColor Green }
function Write-Warn($m){ Write-Host "[WARN] $m" -ForegroundColor Yellow }
function Write-Err($m){ Write-Host "[ERR]  $m" -ForegroundColor Red }

function Test-Command($name) {
    return $null -ne (Get-Command $name -ErrorAction SilentlyContinue)
}

function Get-PortPid($port) {
    $conn = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($conn) { return [int]$conn.OwningProcess }
    return $null
}

function Test-Http($url) {
    try {
        $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 3
        return $r.StatusCode -ge 200 -and $r.StatusCode -lt 500
    } catch { return $false }
}

function Wait-Http($url, $name, $seconds) {
    $deadline = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $deadline) {
        if (Test-Http $url) { return $true }
        Start-Sleep -Milliseconds 800
    }
    Write-Err "$name tidak merespons di $url dalam $seconds detik."
    return $false
}

function Read-PidFile($path) {
    if (-not (Test-Path $path)) { return $null }
    $raw = (Get-Content $path -ErrorAction SilentlyContinue | Select-Object -First 1)
    if ($raw -match '^\d+$') { return [int]$raw }
    return $null
}

function Test-OurProcess($pidValue, $expected) {
    if (-not $pidValue) { return $false }
    $p = Get-Process -Id $pidValue -ErrorAction SilentlyContinue
    if (-not $p) { return $false }
    return $true
}

function Resolve-Python($root) {
    $candidates = @(
        (Join-Path $root '.venv\Scripts\python.exe'),
        (Join-Path $root 'venv\Scripts\python.exe'),
        (Join-Path $root 'python-api\.venv\Scripts\python.exe')
    )
    foreach ($c in $candidates) { if (Test-Path $c) { return $c } }
    if (Test-Command 'python') { return 'python' }
    if (Test-Command 'py') { return 'py' }
    return $null
}

Write-Host ""
Write-Host "=== WebPrediksi Startup ===" -ForegroundColor White
Write-Host "Root: $Root"
Write-Host ""

if (-not (Test-Command 'php')) {
    Write-Err "PHP tidak ditemukan di PATH. Instal PHP/Laragon lalu pastikan perintah 'php' bisa dijalankan."
    exit 1
}
Write-Ok "PHP tersedia: $((Get-Command php).Source)"

$python = Resolve-Python $Root
if (-not $python) {
    Write-Err "Python tidak ditemukan. Instal Python 3 lalu pastikan 'python' tersedia."
    Write-Host "Instruksi: buat virtual environment dengan: python -m venv .venv" -ForegroundColor Yellow
    Write-Host "Lalu aktifkan: .venv\Scripts\activate" -ForegroundColor Yellow
    Write-Host "Lalu instal dependensi: python -m pip install -r python-api\requirements.txt" -ForegroundColor Yellow
    exit 1
}
Write-Ok "Python tersedia: $python"

$pyVersion = & $python --version 2>&1
Write-Info "Versi Python: $pyVersion"

if (-not (Test-Path (Join-Path $Root 'artisan'))) {
    Write-Err "File artisan tidak ditemukan. Jalankan script dari folder proyek WebPrediksi."
    exit 1
}
if (-not (Test-Path (Join-Path $Root 'python-api\main.py'))) {
    Write-Err "python-api\main.py tidak ditemukan."
    exit 1
}

Write-Info "Memeriksa dependensi FastAPI/Uvicorn..."
$depCheck = & $python -c "import fastapi, uvicorn; print('ok')" 2>&1
if ($LASTEXITCODE -ne 0) {
    Write-Err "Dependensi FastAPI/Uvicorn belum terinstal pada Python yang dipilih."
    Write-Host "Gunakan Python proyek/venv, lalu jalankan:" -ForegroundColor Yellow
    Write-Host "  python -m pip install -r python-api\requirements.txt" -ForegroundColor Yellow
    Write-Host "Jika belum ada venv:" -ForegroundColor Yellow
    Write-Host "  python -m venv .venv" -ForegroundColor Yellow
    Write-Host "  .venv\Scripts\activate" -ForegroundColor Yellow
    Write-Host "  python -m pip install -r python-api\requirements.txt" -ForegroundColor Yellow
    exit 1
}
Write-Ok "Dependensi FastAPI/Uvicorn tersedia."

if (-not (Test-Path $RunDir)) { New-Item -ItemType Directory -Path $RunDir | Out-Null }

# Laravel
$laravelPid = Read-PidFile $LaravelPidFile
$laravelPortPid = Get-PortPid $LaravelPort
$laravelReady = Test-Http $LaravelUrl
if ($laravelReady) {
    Write-Warn "Laravel sudah merespons di $LaravelUrl (port $LaravelPort). Tidak menjalankan duplikat."
} elseif ($laravelPortPid) {
    Write-Err "Port $LaravelPort sudah dipakai oleh PID $laravelPortPid, tapi bukan WebPrediksi Laravel yang merespons. Hentikan proses itu atau ubah konfigurasi."
    exit 1
} else {
    Write-Info "Menjalankan Laravel di $LaravelUrl ..."
    $laravelProc = Start-Process -FilePath "php" -ArgumentList "artisan serve --host=127.0.0.1 --port=$LaravelPort" -WorkingDirectory $Root -PassThru -WindowStyle Minimized
    Set-Content -Path $LaravelPidFile -Value $laravelProc.Id
    Write-Ok "Laravel dimulai (PID $($laravelProc.Id))."
}

# FastAPI
$apiPid = Read-PidFile $ApiPidFile
$apiPortPid = Get-PortPid $ApiPort
$apiReady = Test-Http "$ApiUrl/health"
if ($apiReady) {
    Write-Warn "FastAPI sudah merespons di $ApiUrl (port $ApiPort). Tidak menjalankan duplikat."
} elseif ($apiPortPid) {
    Write-Err "Port $ApiPort sudah dipakai oleh PID $apiPortPid, tapi bukan WebPrediksi FastAPI yang merespons. Hentikan proses itu atau ubah konfigurasi."
    exit 1
} else {
    Write-Info "Menjalankan FastAPI di $ApiUrl ..."
    $apiArgs = "-m uvicorn main:app --host 127.0.0.1 --port $ApiPort"
    $apiProc = Start-Process -FilePath $python -ArgumentList $apiArgs -WorkingDirectory (Join-Path $Root 'python-api') -PassThru -WindowStyle Minimized
    Set-Content -Path $ApiPidFile -Value $apiProc.Id
    Write-Ok "FastAPI dimulai (PID $($apiProc.Id))."
}

Write-Info "Menunggu server siap..."
$laravelOk = Wait-Http $LaravelUrl "Laravel" 20
$apiOk = Wait-Http "$ApiUrl/health" "FastAPI" 25

if (-not $laravelOk -or -not $apiOk) {
    Write-Err "Startup belum lengkap. Cek jendela/log proses."
    if (-not $laravelOk) { Write-Host "  - Coba jalankan manual: php artisan serve --host=127.0.0.1 --port=$LaravelPort" -ForegroundColor Yellow }
    if (-not $apiOk) { Write-Host "  - Coba jalankan manual: cd python-api; $python -m uvicorn main:app --host 127.0.0.1 --port $ApiPort" -ForegroundColor Yellow }
    exit 1
}

# Extra health detail
try {
    $health = Invoke-RestMethod -Uri "$ApiUrl/health" -TimeoutSec 5
    Write-Ok "FastAPI health: status=$($health.status) model_ready=$($health.model_ready) model_dir=$($health.model_dir)"
} catch {
    Write-Warn "Health FastAPI terbaca, tapi detail JSON tidak bisa diambil."
}

Write-Host ""
Write-Ok "WebPrediksi siap digunakan."
Write-Host "Aplikasi Laravel : $LaravelUrl" -ForegroundColor Green
Write-Host "API FastAPI      : $ApiUrl" -ForegroundColor Green
Write-Host "Dokumentasi API  : $ApiUrl/docs" -ForegroundColor Green
Write-Host "Health API       : $ApiUrl/health" -ForegroundColor Green
Write-Host ""
Write-Host "Untuk menghentikan: jalankan stop-webprediksi.bat" -ForegroundColor Cyan
