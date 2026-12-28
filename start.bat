@echo off
setlocal
cd /d "%~dp0"
if not exist .env (
  echo Run setup.bat first.
  pause
  exit /b 1
)
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" for %%P in (php.exe) do set "PHP=%%~$PATH:P"
set "PHP_INI_SCAN_DIR=%~dp0php-ini"
if "%SEAS_PORT%"=="" set "SEAS_PORT=8000"
"%PHP%" -r "preg_match('/DB_PORT=(\d+)/', file_get_contents('.env'), $p); exit(@fsockopen('127.0.0.1', (int) $p[1], $e, $m, 2) ? 0 : 1);"
if errorlevel 1 (
  echo MySQL is not running. Start MySQL in the XAMPP Control Panel, then run start.bat again.
  pause
  exit /b 1
)
echo SEAS runs at http://127.0.0.1:%SEAS_PORT%  Keep this window open. Press Ctrl+C to stop.
if "%SEAS_NO_BROWSER%"=="" start "" http://127.0.0.1:%SEAS_PORT%
"%PHP%" artisan serve --no-reload --port=%SEAS_PORT%
