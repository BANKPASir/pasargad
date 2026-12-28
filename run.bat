@echo off
setlocal
cd /d "%~dp0"

rem ---------------------------------------------------------
rem  Run the site on a local port (with PHP support).
rem  Double click this file, or in a terminal:  run.bat 3000
rem ---------------------------------------------------------

set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

echo %PORT%| findstr /r "^[0-9][0-9]*$" >nul
if errorlevel 1 (
    echo [!] "%PORT%" is not a valid port number. Using 8000.
    set "PORT=8000"
)

title Local site - port %PORT%

rem ---- look for php.exe ----
set "PHP_EXE="
where php >nul 2>nul && set "PHP_EXE=php"
if not defined PHP_EXE if exist "%~dp0php\php.exe" set "PHP_EXE=%~dp0php\php.exe"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe"
if not defined PHP_EXE if exist "%LOCALAPPDATA%\php\php.exe" set "PHP_EXE=%LOCALAPPDATA%\php\php.exe"

echo.
if defined PHP_EXE goto :with_php

echo [!] PHP was not found, so .php files will NOT work.
echo     Install XAMPP or put php.exe in a "php" folder next to this file.
echo     Falling back to the simple server without PHP.
echo.
echo Starting local server on port %PORT% ...
echo Close this window or press Ctrl+C to stop.
echo.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0serve.ps1" -Port %PORT%
goto :done

:with_php
echo Using PHP: %PHP_EXE%
echo Open: http://localhost:%PORT%/
echo Admin: http://localhost:%PORT%/admin.php
echo Close this window or press Ctrl+C to stop.
echo.
"%PHP_EXE%" -S localhost:%PORT% -t "%CD%" router.php

:done
echo.
echo Server closed.
pause
