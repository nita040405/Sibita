@echo off
setlocal
cd /d "%~dp0"

rem Pin PHPUnit and every concurrent worker to the isolated test database.
set "APP_ENV=testing"
set "DB_CONNECTION=mysql"
set "DB_DATABASE=thesis_guidance_system_test"
set "DB_URL="

php artisan test tests/Feature/QuotaConcurrencyTest.php --filter=test_only_one_of_three_simultaneous_approvals_can_use_the_last_active_slot
set "TEST_EXIT_CODE=%ERRORLEVEL%"
endlocal & exit /b %TEST_EXIT_CODE%
