@echo off
echo Fixing Login Issue...
php fix_admin.php
if %errorlevel% neq 0 (
    echo PHP command failed. Opening browser to fix...
    start http://localhost:8000/fix_admin.php
)
echo.
echo Now try logging in again.
pause
