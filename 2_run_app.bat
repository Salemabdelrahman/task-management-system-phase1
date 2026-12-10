@echo off
echo Starting Local Server...
echo Opening http://localhost:8000/index.php
start http://localhost:8000/index.php
php -S 127.0.0.1:8000
pause
