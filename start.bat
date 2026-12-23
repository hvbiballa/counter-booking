@echo off
REM Runs the app on this PC. Close the window to stop. MySQL must be running (XAMPP Control Panel).
cd /d "%~dp0"
set "PHP=php"
if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
echo Customers:  http://localhost:8000
echo Staff:      http://localhost:8000/staff/login
"%PHP%" -d upload_max_filesize=20M -d post_max_size=60M -S localhost:8000 router.php
pause
