@echo off
cd /d "%~dp0"
echo === بعد رفع الملفات إلى السيرفر (مجلد dom) نفّذ هناك ===
echo.
echo   composer install --no-dev --optimize-autoloader
echo   copy .env.production.example .env
echo   php artisan key:generate
echo   php artisan config:clear
echo   php artisan route:clear
echo   chmod -R 775 storage bootstrap/cache   ^(Linux^)
echo.
echo تأكد أن document root يشير إلى public/
echo وإن كان المسار /dom/ راجع public\htaccess-subdirectory-dom.example
echo.
echo اختبار: https://api.theabdev.com/dom/api/health  يجب أن يرجع ok:true
echo.
pause
