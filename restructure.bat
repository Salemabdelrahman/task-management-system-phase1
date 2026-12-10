@echo off
echo Restructuring project...

:: Create directories if they don't exist
if not exist "backend\includes" mkdir "backend\includes"
if not exist "backend\api" mkdir "backend\api"
if not exist "frontend\assets" mkdir "frontend\assets"

:: Move directories by copying content and removing source (safer)
xcopy /E /I /Y "includes" "backend\includes"
if %errorlevel% equ 0 rmdir /S /Q "includes"

xcopy /E /I /Y "api" "backend\api"
if %errorlevel% equ 0 rmdir /S /Q "api"

:: Move assets
xcopy /E /I /Y "assets" "frontend\assets"
if %errorlevel% equ 0 rmdir /S /Q "assets"

:: Move Backend Files
move /Y "install_db.php" "backend\"
move /Y "setup.sql" "backend\"
move /Y "seed_data.php" "backend\"

:: Move Frontend Files
move /Y "dashboard.php" "frontend\"
move /Y "departments.php" "frontend\"
move /Y "tasks.php" "frontend\"
move /Y "users.php" "frontend\"
move /Y "files.php" "frontend\"
move /Y "index.php" "frontend\"
move /Y "request_reset.php" "frontend\"
move /Y "admin_reset_requests.php" "frontend\"
move /Y "logout.php" "frontend\"
move /Y "department_details.php" "frontend\"

echo Done.
pause
