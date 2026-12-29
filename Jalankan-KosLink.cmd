@echo off
setlocal
cd /d "%~dp0"
title KosLink - Server lokal
if exist "%~dp0..\..\work\php\php.exe" set "PATH=%~dp0..\..\work\php;%PATH%"
where.exe php.exe >nul 2>nul
if errorlevel 1 (
    echo PHP 8.4.1 atau yang lebih baru diperlukan. Baca README.md.
    goto gagal
)
if not exist vendor\autoload.php (
    echo Menyiapkan dependensi PHP dengan Composer...
    call composer install --no-interaction --prefer-dist
    if errorlevel 1 goto gagal
)
if not exist .env (
    php -r "$s=file_get_contents('.env.example'); $s=preg_replace('/^DB_.*\R/m','',$s); file_put_contents('.env',$s.PHP_EOL.'DB_CONNECTION=sqlite'.PHP_EOL); if(!is_file('database/database.sqlite'))touch('database/database.sqlite');"
    if errorlevel 1 goto gagal
    php artisan key:generate
    if errorlevel 1 goto gagal
    php artisan migrate --seed
    if errorlevel 1 goto gagal
)
php -r "$s=@fsockopen('127.0.0.1',8787,$errno,$errstr,0.5); exit($s?0:1);"
if not errorlevel 1 (
    echo Port 8787 sudah digunakan. Periksa halaman yang terbuka.
    start "" "http://127.0.0.1:8787"
    exit /b 0
)
echo KosLink tersedia di http://127.0.0.1:8787
echo Biarkan jendela ini terbuka. Tekan Ctrl+C untuk berhenti.
start "" "http://127.0.0.1:8787"
php artisan serve --host=127.0.0.1 --port=8787 --tries=1
if not errorlevel 1 exit /b 0
:gagal
echo Server belum bisa dimulai. Periksa pesan di atas dan README.md.
pause
exit /b 1
