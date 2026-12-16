$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
if (-not (Test-Path (Join-Path $Root 'artisan'))) { $Root = $PSScriptRoot }
$RunDir = Join-Path $Root '.run'
$LaravelPidFile = Join-Path $RunDir 'laravel.pid'
$ApiPidFile = Join-Path $RunDir 'fastapi.pid'
$LaravelPort = 8000
$ApiPort = 8001

function Write-Info($m){ Write-Host "[INFO] $m" -ForegroundColor Cyan }
function Write-Ok($m){ Write-Host "[OK]   $m" -ForegroundColor Green }
function Write-Warn($m){ Write-Host "[WARN] $m" -ForegroundColor Yellow }

function Read-PidFile($path) {
    if (-not (Test-Path $path)) { return $null }
    $raw = (Get-Content $path -ErrorAction SilentlyContinue | Select-Object -First 1)
    if ($raw -match '^\d+$') { return [int]$raw }
    return $null
}

function Get-PortPid($port) {
    $conn = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($conn) { return [int]$conn.OwningProcess }
    return $null
}

function Stop-Owned($name, $pidFile, $port) {
    $pidValue = Read-PidFile $pidFile
    $portPid = Get-PortPid $port
    $targetPid = $null

    if ($pidValue -and (Get-Process -Id $pidValue -ErrorAction SilentlyContinue)) {
        $targetPid = $pidValue
    } elseif ($portPid -and $pidValue -and $portPid -eq $pidValue) {
        $targetPid = $portPid
    } elseif ($pidValue -and -not (Get-Process -Id $pidValue -ErrorAction SilentlyContinue)) {
        Write-Warn "$name PID file ada ($pidValue) tapi proses sudah tidak aktif."
        Remove-Item $pidFile -Force -ErrorAction SilentlyContinue
        return
    } else {
        if ($portPid) {
            Write-Warn "$name port $port dipakai PID $portPid, tapi bukan PID milik WebPrediksi. Tidak dihentikan."
        } else {
            Write-Info "$name tidak sedang berjalan (tidak ada PID file/port)."
        }
        if (Test-Path $pidFile) { Remove-Item $pidFile -Force -ErrorAction SilentlyContinue }
        return
    }

    try {
        Stop-Process -Id $targetPid -Force -ErrorAction Stop
        Start-Sleep -Milliseconds 300
        if (Get-Process -Id $targetPid -ErrorAction SilentlyContinue) {
            Write-Warn "$name PID $targetPid masih aktif setelah stop."
        } else {
            Write-Ok "$name dihentikan (PID $targetPid)."
        }
    } catch {
        Write-Warn "Gagal menghentikan $name PID ${targetPid}: $($_.Exception.Message)"
    }
    if (Test-Path $pidFile) { Remove-Item $pidFile -Force -ErrorAction SilentlyContinue }
}

Write-Host ""
Write-Host "=== WebPrediksi Stop ===" -ForegroundColor White
Stop-Owned "Laravel" $LaravelPidFile $LaravelPort
Stop-Owned "FastAPI" $ApiPidFile $ApiPort
Write-Host "Selesai." -ForegroundColor Green

