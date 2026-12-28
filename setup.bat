@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" for %%P in (php.exe) do set "PHP=%%~$PATH:P"
if not exist "%PHP%" (
  echo PHP was not found. Install XAMPP to C:\xampp first. See docs\GUIDE.md.
  pause
  exit /b 1
)
"%PHP%" setup.php
set "RESULT=%ERRORLEVEL%"
pause
exit /b %RESULT%
