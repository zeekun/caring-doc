@echo off
setlocal
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

if not "%PHP_BIN%"=="" goto :run
if exist "C:\xampp\php\php.exe" (
  set "PHP_BIN=C:\xampp\php\php.exe"
  goto :run
)
for %%I in (php.exe) do if not "%%~$PATH:I"=="" set "PHP_BIN=%%~$PATH:I"

:run
if "%PHP_BIN%"=="" (
  echo.
  echo PHP was not found.
  echo Install XAMPP or Laragon, add php.exe to PATH, or set PHP_BIN to your php.exe path.
  echo.
  exit /b 1
)

echo.
echo Starting Caring Doc with "%PHP_BIN%"
echo   Website: http://127.0.0.1:%PORT%
echo   Admin:   http://127.0.0.1:%PORT%/admin/
echo   Health:  http://127.0.0.1:%PORT%/api/health
echo Press Ctrl+C to stop.
echo.
"%PHP_BIN%" -S 127.0.0.1:%PORT% -t "%~dp0." "%~dp0router.php"
