#!/usr/bin/env bash
# Local development launcher (macOS / Linux / WSL / Git Bash).
# Usage: ./dev.sh [port]   or   PORT=8080 ./dev.sh
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PORT="${PORT:-${1:-8000}}"
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"

if [ -z "$PHP_BIN" ]; then
  echo "PHP was not found. Install PHP 8.1+ or set PHP_BIN to your php binary." >&2
  exit 1
fi

echo ""
echo "Starting Caring Doc with $PHP_BIN"
echo "  Website: http://127.0.0.1:${PORT}"
echo "  Admin:   http://127.0.0.1:${PORT}/admin/"
echo "  Health:  http://127.0.0.1:${PORT}/api/health"
echo "Press Ctrl+C to stop."
echo ""

exec "$PHP_BIN" -S "127.0.0.1:${PORT}" -t "$DIR" "$DIR/router.php"
