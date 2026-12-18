#!/usr/bin/env bash
# ============================================================
#  LIU Lost & Found - helper menu (Mac / Linux)
#  Run from the project folder:  bash dev.sh
# ============================================================
cd "$(dirname "$0")" || exit 1

# ---------- 1) First-time setup ----------
setup() {
    echo "[1/8] Installing PHP packages..."
    composer install || return 1

    echo "[2/8] Installing JS packages..."
    npm install || return 1

    echo "[3/8] Creating .env if it does not exist..."
    [ -f .env ] || cp .env.example .env

    echo "[4/8] Generating the app key if it is empty..."
    # key:generate would overwrite an existing key, so only run it when APP_KEY is empty.
    grep -Eq '^APP_KEY=.+' .env || php artisan key:generate || return 1

    echo "[5/8] Creating the MySQL database if it is missing (MySQL must be running)..."
    php artisan liu:create-database || return 1

    echo "[6/8] Running migrations and seeding test accounts..."
    php artisan migrate --seed --force || return 1

    echo "[7/8] Linking public storage (photo uploads)..."
    php artisan storage:link

    echo "[8/8] Building front-end assets..."
    npm run build || return 1

    echo
    echo "Setup finished. Choose option 2 to start the app."
}

# ---------- 2) Start the app ----------
start_app() {
    echo "Starting the app (server, queue, logs, Vite). Press Ctrl+C to stop."
    composer run dev
}

# ---------- 3) Reset the database ----------
reset_db() {
    read -r -p "This DELETES all data and reseeds. Type YES to continue: " confirm
    if [ "$confirm" = "YES" ]; then
        php artisan migrate:fresh --seed --force
    else
        echo "Cancelled."
    fi
}

# ---------- 4) Clear caches ----------
clear_caches() {
    php artisan optimize:clear
}

# ---------- 5) List API routes ----------
list_routes() {
    php artisan route:list --path=api
}

while true; do
    echo
    echo " ==== LIU Lost & Found ===="
    echo "  1) First-time setup"
    echo "  2) Start the app"
    echo "  3) Reset the database (migrate:fresh --seed)"
    echo "  4) Clear caches"
    echo "  5) List API routes"
    echo "  0) Exit"
    echo
    read -r -p "Choose an option: " choice
    case "$choice" in
        1) setup || echo "Something failed - read the message above, fix it, and run the step again." ;;
        2) start_app ;;
        3) reset_db ;;
        4) clear_caches ;;
        5) list_routes ;;
        0) exit 0 ;;
        *) echo "Unknown option." ;;
    esac
done
