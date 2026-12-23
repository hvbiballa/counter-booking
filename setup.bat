@echo off
REM First-time setup on Windows. For sample data run:  setup.bat --demo
cd /d "%~dp0"
set "PHP=php"
if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
"%PHP%" tools\setup.php %*
pause
