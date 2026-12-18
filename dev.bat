@echo off
REM ============================================================
REM  LIU Lost & Found - helper menu (Windows)
REM  Run from the project folder:  dev.bat
REM ============================================================
setlocal
cd /d "%~dp0"

:menu
echo.
echo  ==== LIU Lost ^& Found ====
echo   1) First-time setup
echo   2) Start the app
echo   3) Reset the database (migrate:fresh --seed)
echo   4) Clear caches
echo   5) List API routes
echo   0) Exit
echo.
set "choice="
set /p choice=Choose an option: 

if "%choice%"=="1" goto setup
if "%choice%"=="2" goto start
if "%choice%"=="3" goto reset
if "%choice%"=="4" goto clear
if "%choice%"=="5" goto routes
if "%choice%"=="0" goto end
echo Unknown option.
goto menu

REM ---------- 1) First-time setup ----------
:setup
echo.
echo [1/8] Installing PHP packages...
call composer install || goto failed

echo [2/8] Installing JS packages...
call npm install || goto failed

echo [3/8] Creating .env if it does not exist...
if not exist .env copy .env.example .env >nul

echo [4/8] Generating the app key if it is empty...
REM key:generate would overwrite an existing key, so only run it when APP_KEY is empty.
findstr /R /C:"^APP_KEY=.\+" .env >nul || call php artisan key:generate || goto failed

echo [5/8] Creating the MySQL database if it is missing (needs MySQL running, e.g. XAMPP)...
call php artisan liu:create-database || goto failed

echo [6/8] Running migrations and seeding test accounts...
call php artisan migrate --seed --force || goto failed

echo [7/8] Linking public storage (photo uploads)...
call php artisan storage:link

echo [8/8] Building front-end assets...
call npm run build || goto failed

echo.
echo Setup finished. Choose option 2 to start the app.
goto menu

REM ---------- 2) Start the app ----------
:start
echo.
echo Starting the app (server, queue, logs, Vite). Press Ctrl+C to stop.
call composer run dev
goto menu

REM ---------- 3) Reset the database ----------
:reset
echo.
set "confirm="
set /p confirm=This DELETES all data and reseeds. Type YES to continue: 
if /i not "%confirm%"=="YES" (
    echo Cancelled.
    goto menu
)
call php artisan migrate:fresh --seed --force
goto menu

REM ---------- 4) Clear caches ----------
:clear
echo.
call php artisan optimize:clear
goto menu

REM ---------- 5) List API routes ----------
:routes
echo.
call php artisan route:list --path=api
goto menu

:failed
echo.
echo Something failed - read the message above, fix it, and run the step again.
goto menu

:end
endlocal
