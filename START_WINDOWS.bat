@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>&1 || (echo Install PHP 8.2 or newer and add it to PATH. & goto fail)
where composer >nul 2>&1 || (echo Install Composer 2 and reopen the terminal. & goto fail)
if not exist .env copy .env.example .env >nul
if not exist vendor\autoload.php call composer install --prefer-dist --no-interaction
if not exist vendor\autoload.php goto fail
findstr /B /C:"APP_KEY=base64:" .env >nul || (php artisan key:generate || goto fail)
if not exist database\database.sqlite type nul >database\database.sqlite
php artisan migrate || goto fail
php artisan gmet:admin --if-missing || goto fail
echo Visit http://127.0.0.1:8000 in your browser. Press Ctrl+C to stop.
pushd public
php -d upload_max_filesize=10M -d post_max_size=12M -S 127.0.0.1:8000 -t . ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
popd
exit /b
:fail
echo See README.md for manual installation and troubleshooting.
pause
exit /b 1
