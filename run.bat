@echo off
setlocal EnableExtensions
chcp 65001 >nul
cd /d "%~dp0"
title Lyvo Dashboard

set "PHP_BIN="
if defined LYVO_PHP set "PHP_BIN=%LYVO_PHP%"

if not defined PHP_BIN (
    for /f "delims=" %%P in ('where php 2^>nul') do (
        if not defined PHP_BIN (
            echo(%%~fP| findstr /I /C:"\WindowsApps\" >nul
            if errorlevel 1 (
                "%%~fP" -r "exit(0);" >nul 2>nul
                if not errorlevel 1 set "PHP_BIN=%%~fP"
            )
        )
    )
)

if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-8.1*") do (
        if not defined PHP_BIN if exist "%%~fD\php.exe" set "PHP_BIN=%%~fD\php.exe"
    )
)

if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-*") do (
        if not defined PHP_BIN if exist "%%~fD\php.exe" set "PHP_BIN=%%~fD\php.exe"
    )
)

if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN (
    for /d %%D in ("C:\wamp64\bin\php\php*") do (
        if not defined PHP_BIN if exist "%%~fD\php.exe" set "PHP_BIN=%%~fD\php.exe"
    )
)
if not defined PHP_BIN if exist "%ProgramFiles%\PHP\php.exe" set "PHP_BIN=%ProgramFiles%\PHP\php.exe"
if not defined PHP_BIN if exist "%ProgramFiles%\php\php.exe" set "PHP_BIN=%ProgramFiles%\php\php.exe"

if not defined PHP_BIN (
    echo.
    echo [ERROR] PHP 8.1+ was not found.
    echo Install PHP or Laragon, or set the LYVO_PHP environment variable to php.exe.
    echo.
    pause
    exit /b 1
)

echo Using PHP: %PHP_BIN%
"%PHP_BIN%" "%~dp0run.php" %*
set "EXIT_CODE=%ERRORLEVEL%"

if not "%EXIT_CODE%"=="0" (
    echo.
    echo The runner stopped with exit code %EXIT_CODE%.
    pause
)

endlocal & exit /b %EXIT_CODE%
