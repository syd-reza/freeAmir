#!/usr/bin/env bash
# MotoLavazem - dockerized local web mode: Laravel in the app container + Vite hot reload.
# Single entry point: double-click this file, or run ./run-web.sh from a terminal.
set -u

# Launched from a file manager there is no terminal to talk to, so reopen in one.
if [ ! -t 1 ]; then
    self="$(readlink -f "$0")"
    if command -v xdg-terminal-exec >/dev/null 2>&1; then
        exec xdg-terminal-exec --dir="$(dirname "$self")" --title=MotoLavazem-Web bash "$self" "$@"
    fi
fi

cd "$(dirname "$(readlink -f "$0")")" || exit 1


APP_PORT="${APP_PORT:-}"
VITE_PORT="${VITE_PORT:-}"
if [ -f .env ]; then
    [ -z "$APP_PORT" ] && APP_PORT="$(sed -n 's/^APP_PORT=//p' .env | tail -1)"
    [ -z "$VITE_PORT" ] && VITE_PORT="$(sed -n 's/^VITE_PORT=//p' .env | tail -1)"
fi
# 8080 is taken by phpmyadmin in docker-compose.yml, so default to 8000
APP_PORT="${APP_PORT:-8000}"
VITE_PORT="${VITE_PORT:-5173}"
URL="http://127.0.0.1:${APP_PORT}"
# If this script is started elevated, stay owned by the desktop user inside the container.
OWNER_UID="${SUDO_UID:-${PKEXEC_UID:-}}"
OWNER_GID="${SUDO_GID:-$OWNER_UID}"
ask() { printf "%s" "$1"; read -r _ 2>/dev/null </dev/tty || true; }
die() { echo; echo "[error] $1"; ask "Press Enter to close this window..."; exit 1; }

# Only one launcher may own the stack: a second instance's cleanup would stop
# the containers and delete public/hot out from under the running one.
LOCK="${TMPDIR:-/tmp}/freeamir-run-web.lock"
exec 9>"$LOCK"
if ! flock -n 9; then
    echo "[run] MotoLavazem is already running in another window."
    echo "[run] Nothing to do here - this window can be closed."
    if [ -f public/hot ] && command -v xdg-open >/dev/null 2>&1; then
        xdg-open "$URL" >/dev/null 2>&1 &
    fi
    ask "Press Enter to close this window..."
    exit 0
fi

echo "=== MotoLavazem - dockerized web mode (Vite hot reload) ==="
echo "URL: $URL"
echo

[ -f docker-compose.yml ] || die "docker-compose.yml not found in $(pwd)"

# --- docker access -------------------------------------------------------
command -v docker >/dev/null 2>&1 || die "docker is not installed."
DK="docker"
if ! docker info >/dev/null 2>&1; then
    if sudo -n docker info >/dev/null 2>&1; then
        DK="sudo -n docker"
    elif command -v sudo >/dev/null 2>&1; then
        echo "[setup] Docker needs root here (no docker group) - you may be asked for your password."
        DK="sudo docker"
    else
        die "Cannot access the Docker daemon. Add your user to the docker group first."
    fi
fi

# --- .env bootstrap ------------------------------------------------------
if [ ! -f .env ]; then
    grep -v "^\[TEMPLATE\]" .env.example > .env
    echo "[setup] .env created from .env.example"
fi
setenv() {
    if grep -qE "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$2|" .env
    else
        printf '%s=%s\n' "$1" "$2" >> .env
    fi
}
if [ "$(id -u)" = 0 ] && [ -n "$OWNER_UID" ]; then
    setenv WWWUSER "$OWNER_UID"
    setenv WWWGROUP "$OWNER_GID"
else
    setenv WWWUSER "$(id -u)"
    setenv WWWGROUP "$(id -g)"
fi
setenv APP_PORT "$APP_PORT"
setenv VITE_PORT "$VITE_PORT"
setenv APP_URL "$URL"
if grep -qE '^DB_HOST=(127\.0\.0\.1|localhost)?$' .env; then
    setenv DB_HOST mariadb
fi
if grep -qE '^DB_PASSWORD=$' .env; then
    setenv DB_PASSWORD password
    echo "[setup] empty DB_PASSWORD set to 'password' for the local MariaDB container"
fi
echo "[setup] .env: APP_URL=$URL, APP_PORT=$APP_PORT, VITE_PORT=$VITE_PORT"

# sail's compose file bind-mounts this file; an empty dir breaks MariaDB init
if [ ! -f vendor/laravel/sail/database/mariadb/create-testing-database.sh ]; then
    mkdir -p vendor/laravel/sail/database/mariadb
    : > vendor/laravel/sail/database/mariadb/create-testing-database.sh
fi

# --- teardown (armed before anything is started) -------------------------
LOG=""
VPID=""
LOGPID=""
UP=0
DONE=0
cleanup() {
    [ "$DONE" = 1 ] && return
    DONE=1
    # A second Ctrl+C must not abort the teardown halfway through.
    trap '' INT TERM HUP
    echo
    echo "[stop] Stopping Vite and containers..."
    if [ -n "$VPID" ] && kill -0 "$VPID" 2>/dev/null; then
        kill "$VPID" 2>/dev/null
        wait "$VPID" 2>/dev/null
    fi
    if [ -n "$LOGPID" ] && kill -0 "$LOGPID" 2>/dev/null; then
        kill "$LOGPID" 2>/dev/null
    fi
    if [ "$UP" = 1 ]; then
        $DK compose exec -T --user=sail laravel.test sh -lc 'pkill -f vite' >/dev/null 2>&1
        $DK compose stop >/dev/null 2>&1
    fi
    rm -f public/hot
    [ -n "$LOG" ] && rm -f "$LOG"
    if [ "$(id -u)" = 0 ] && [ -n "$OWNER_UID" ]; then
        chown "$OWNER_UID:$OWNER_GID" .env 2>/dev/null || true
    fi
}
trap cleanup EXIT
trap 'cleanup; exit 130' INT TERM HUP

# --- start the stack ----------------------------------------------------
echo
echo "[run] Starting containers (first run builds the image and can take several minutes)..."
# Avoid registry lookups (including implicit :latest tags) on an installed stack.
mapfile -t images < <($DK compose config --images)
if $DK image inspect "${images[@]}" >/dev/null 2>&1; then
    echo "[run] All images available locally - starting without pulls or builds."
    $DK compose up -d --pull never --no-build || die "docker compose up failed - see the output above."
elif $DK image inspect sail-8.3/app >/dev/null 2>&1; then
    $DK compose up -d || die "docker compose up failed - see the output above."
else
    $DK compose up -d --build || die "docker compose up failed - see the output above."
fi
UP=1

tries=0
until $DK compose exec -T laravel.test true >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 90 ]; then
        $DK compose logs --tail=30 laravel.test
        die "the app container did not become ready."
    fi
    sleep 2
done
echo "[run] Containers are up."

# --- app key, dependencies, database ------------------------------------
if ! grep -qE "^APP_KEY=.+" .env; then
    $DK compose exec -T --user=sail laravel.test php artisan key:generate
fi
if [ ! -f vendor/autoload.php ]; then
    echo "[setup] composer install (in container)..."
    $DK compose exec -T --user=sail laravel.test composer install --no-interaction
fi
if [ ! -d node_modules ]; then
    echo "[setup] npm install (in container)..."
    $DK compose exec -T --user=sail laravel.test npm install
fi

# --- is PHP serving at all? ----------------------------------------------
# Any HTTP status line (even a 500) proves the web server is alive, so this
# is checked before Vite runs and before any asset-dependent page exists.
http_status() {
    _line=""
    { exec 3<>/dev/tcp/127.0.0.1/"$APP_PORT"; } 2>/dev/null || return 1
    printf 'GET / HTTP/1.0\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n' >&3 2>/dev/null || { exec 3<&- 2>/dev/null; return 1; }
    IFS= read -r _line <&3 || true
    exec 3<&- 2>/dev/null || true
    case "$_line" in
        HTTP/*) printf '%s' "${_line#* }" | cut -d' ' -f1; return 0 ;;
    esac
    return 1
}
php_alive() { [ -n "$(http_status)" ]; }
page_ok() {
    _status="$(http_status)"
    case "$_status" in
        2*|3*) return 0 ;;
    esac
    return 1
}

# supervisor gives up on PHP if artisan dies while composer/npm install runs,
# leaving the container with no web server at all.
if ! php_alive; then
    echo "[setup] The web server is not answering - restarting the app container so PHP picks up the installed dependencies..."
    $DK compose restart laravel.test >/dev/null 2>&1
fi
i=0
while ! php_alive && [ "$i" -lt 60 ]; do
    sleep 2
    i=$((i + 1))
done
if ! php_alive; then
    $DK compose logs --tail=30 laravel.test
    die "the web server never started inside the container."
fi

OUT=""
for _ in $(seq 1 60); do
    OUT="$($DK compose exec -T --user=sail laravel.test php artisan migrate:status --no-ansi 2>&1 || true)"
    case "$OUT" in
        *"SQLSTATE"* | *"Connection refused"* | *"could not find driver"*) sleep 2 ;;
        *) break ;;
    esac
done
if echo "$OUT" | grep -qi "Migration table not found"; then
    echo "[setup] Fresh database - running migrations and seeders..."
    $DK compose exec -T --user=sail laravel.test php artisan migrate --seed --force
else
    $DK compose exec -T --user=sail laravel.test php artisan migrate --force
fi

# --- Vite (hot reload) in the container ---------------------------------
echo "[run] Starting Vite inside the container on 0.0.0.0:${VITE_PORT} ..."
LOG="$(mktemp -t freeamir-vite.XXXXXX.log)"
# A hot file left over from a dead dev server makes Laravel proxy to nothing.
rm -f public/hot
$DK compose exec -T --user=sail laravel.test pkill -f vite >/dev/null 2>&1
$DK compose exec -T --user=sail laravel.test npm --offline run dev -- --host 0.0.0.0 --port "$VITE_PORT" >"$LOG" 2>&1 &
VPID=$!
i=0
while [ ! -f public/hot ] && [ "$i" -lt 60 ]; do
    if ! kill -0 "$VPID" 2>/dev/null; then
        echo "[error] Vite failed to start. Log:"
        cat "$LOG"
        break
    fi
    sleep 0.5
    i=$((i + 1))
done
# Without public/hot Laravel looks for a compiled manifest and answers 500,
# so build the assets when the dev server is not available.
if [ ! -f public/hot ]; then
    echo "[warn] Vite did not report ready after 30s - building assets instead so pages still render (log: $LOG)."
    $DK compose exec -T --user=sail laravel.test npm run build || echo "[warn] npm run build failed - pages that load assets may still error."
fi

# --- tell the truth about the app before opening it ---------------------
_ok=0
for _ in $(seq 1 30); do
    if page_ok; then _ok=1; break; fi
    sleep 2
done
if [ "$_ok" = 1 ]; then
    echo "[run] App is answering on $URL"
else
    echo "[warn] $URL is not returning 200 after assets came up (last status: $(http_status))."
    echo "[warn] Vite log: $LOG - container log is shown below."
fi

if [ "$_ok" = 1 ] && command -v xdg-open >/dev/null 2>&1; then
    ( sleep 1; xdg-open "$URL" >/dev/null 2>&1 ) &
fi

echo
echo "[run] Laravel:  $URL   (container port 80 -> $APP_PORT)"
echo "[run] Vite log: $LOG"
echo "[run] Showing container logs. Press Ctrl+C to stop everything."
echo
# Backgrounded + waited so a TERM/INT is handled immediately instead of being
# deferred until the log stream (which never ends) finishes.
$DK compose logs -f --tail=20 laravel.test &
LOGPID=$!
wait "$LOGPID" 2>/dev/null

# Ctrl+C / closed window ends the log stream; stop explicitly as well as via trap
cleanup
echo "Servers stopped."
ask "Press Enter to close this window..."
