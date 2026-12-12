@echo off
setlocal

set "PROJECT_DIR=C:\xampp\htdocs\Thesis Guidance System"

if not exist "%PROJECT_DIR%\backend\" (
    echo ERROR: Folder backend tidak ditemukan:
    echo "%PROJECT_DIR%\backend"
    pause
    exit /b 1
)

if not exist "%PROJECT_DIR%\frontend\" (
    echo ERROR: Folder frontend tidak ditemukan:
    echo "%PROJECT_DIR%\frontend"
    pause
    exit /b 1
)

start "SIBITA Backend" /D "%PROJECT_DIR%\backend" cmd /k "php artisan serve"
start "SIBITA Frontend" /D "%PROJECT_DIR%\frontend" cmd /k "npm run dev"

endlocal
