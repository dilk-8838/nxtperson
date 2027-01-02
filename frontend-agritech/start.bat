@echo off
rem Starts the farming-first website on http://localhost:8001 with the practice database.
cd /d "%~dp0.."
set "PHP=php"
if exist "%CD%\..\tools\php83\php.exe" set "PHP=%CD%\..\tools\php83\php.exe"
set "DB_DATABASE=%CD%\database\practice.sqlite"
set "QUEUE_CONNECTION=sync"
echo Farming-first website: http://localhost:8001
echo Close this window to stop it.
start "" http://localhost:8001
"%PHP%" -S localhost:8001 -t public frontend-agritech/server.php
pause
