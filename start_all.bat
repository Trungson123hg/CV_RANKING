@echo off
start "AI Service (FastAPI)" cmd /k "cd /d %~dp0ai-service && .\venv\Scripts\uvicorn.exe main:app --host 127.0.0.1 --port 8001 --reload"
start "Laravel Web" cmd /k "cd /d %~dp0web-laravel && php artisan serve"
start "Laravel Queue" cmd /k "cd /d %~dp0web-laravel && php artisan queue:work --timeout=300"
