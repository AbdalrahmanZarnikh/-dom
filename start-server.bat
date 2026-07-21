@echo off
cd /d "%~dp0"
echo Starting Laravel backend on http://127.0.0.1:8000
echo (file storage only — no database required)
php artisan serve --host=127.0.0.1 --port=8000
pause
