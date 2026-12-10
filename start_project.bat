@echo off
echo ==========================================
echo      Running New Task Manager Project
echo ==========================================
echo.
echo [1/2] Checking Database...
echo IMPORTANT: Make sure your XAMPP MySQL module is STARTED (Green).
pause
php backend/install_db.php
echo.
echo [2/2] Starting Server...
echo.
echo The browser should open automatically.
echo If not, visit: http://localhost:8000
echo.
start http://localhost:8000
php -S 127.0.0.1:8000
pause
