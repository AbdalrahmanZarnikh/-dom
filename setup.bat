@echo off
cd /d "%~dp0"
echo ========================================
echo  DOM Extractor backend (files only)
echo ========================================
echo.

if not exist "storage\app\exports\html" mkdir "storage\app\exports\html"
if not exist "storage\app\exports\json" mkdir "storage\app\exports\json"
if not exist "storage\app\exports\meta" mkdir "storage\app\exports\meta"

php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate --ansi 2>nul

echo.
echo Ready. Start the server with start-server.bat
echo Uploads are saved under storage\app\exports\
echo.
pause
