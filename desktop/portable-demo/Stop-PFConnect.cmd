@echo off
setlocal
set "PFCONNECT_PHP_EXT=%~dp0runtime\php\ext"
"%~dp0runtime\php\php.exe" -c "%~dp0runtime\php\php.ini" "%~dp0launcher.php" --stop
pause
endlocal
