@echo off
setlocal
cd /d "%~dp0"
echo.
echo Menghentikan WebPrediksi...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0stop-webprediksi.ps1"
set "EXIT_CODE=%ERRORLEVEL%"
echo.
if not "%EXIT_CODE%"=="0" (
  echo Penghentian selesai dengan peringatan. Kode keluar: %EXIT_CODE%
  pause
  exit /b %EXIT_CODE%
)
pause
endlocal
