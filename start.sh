#!/bin/bash
set -e

# If php is not installed (e.g. after container restart/cold boot), auto-install non-interactively
if ! command -v php >/dev/null 2>&1; then
  echo "[Startup] PHP not detected. Installing PHP CLI and SQLite..."
  export DEBIAN_FRONTEND=noninteractive
  apt-get update -qq && apt-get install -y -qq -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" --no-install-recommends php-cli php-sqlite3
fi

echo "[Startup] Starting PHP server on port 3000..."
exec php -S 0.0.0.0:3000 router.php
