@echo off
setlocal
set "PFCONNECT_PHP_EXT=%~dp0runtime\php\ext"
cd /d "%~dp0"
title PFConnect Demo - Keep this window open
"%~dp0runtime\php\php.exe" -c "%~dp0runtime\php\php.ini" -v >nul 2>&1
if errorlevel 1 (
  echo PHP could not start. Install the Microsoft Visual C++ x64 prerequisite first.
  echo Double-click Install-Prerequisite.cmd, then try again.
  pause
  exit /b 1
)
"%~dp0runtime\php\php.exe" -c "%~dp0runtime\php\php.ini" "%~dp0launcher.php"
if errorlevel 1 pause
endlocal
