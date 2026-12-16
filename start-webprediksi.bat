@echo off
setlocal
cd /d "%~dp0"
echo.
echo Menjalankan WebPrediksi...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-webprediksi.ps1"
set "EXIT_CODE=%ERRORLEVEL%"
echo.
if not "%EXIT_CODE%"=="0" (
  echo Startup gagal. Kode keluar: %EXIT_CODE%
  pause
  exit /b %EXIT_CODE%
)
echo Tekan tombol apa saja untuk menutup jendela ini (server tetap berjalan).
pause >nul
endlocal
