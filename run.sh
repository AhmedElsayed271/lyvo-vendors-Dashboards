#!/usr/bin/env bash
set -u

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]:-$0}")" && pwd)"
cd "$SCRIPT_DIR" || exit 1

php_ok() {
  local bin="$1"
  [ -n "$bin" ] && [ -x "$bin" ] || return 1
  "$bin" -r 'exit(version_compare(PHP_VERSION, "8.1.0", ">=") ? 0 : 1);' >/dev/null 2>&1
}

find_php() {
  local candidate

  if [ -n "${LYVO_PHP:-}" ] && php_ok "$LYVO_PHP"; then
    printf '%s\n' "$LYVO_PHP"
    return 0
  fi

  candidate="$(command -v php 2>/dev/null || true)"
  if php_ok "$candidate"; then
    printf '%s\n' "$candidate"
    return 0
  fi

  for candidate in \
    /opt/homebrew/bin/php \
    /usr/local/bin/php \
    /opt/homebrew/opt/php@8.1/bin/php \
    /usr/local/opt/php@8.1/bin/php \
    /Applications/MAMP/bin/php/php8.1*/bin/php \
    /Applications/MAMP/bin/php/php8.2*/bin/php \
    /Applications/MAMP/bin/php/php8.3*/bin/php \
    /Applications/MAMP/bin/php/php*/bin/php \
    /usr/bin/php; do
    if php_ok "$candidate"; then
      printf '%s\n' "$candidate"
      return 0
    fi
  done

  return 1
}

PHP_BIN="$(find_php || true)"

if [ -z "$PHP_BIN" ]; then
  echo "PHP 8.1+ was not found."
  echo "Install PHP (or set LYVO_PHP to the php binary path), then try again."
  if [ -t 0 ]; then
    printf 'Press Enter to close...'
    read -r _ || true
  fi
  exit 1
fi

"$PHP_BIN" "$SCRIPT_DIR/run.php" "$@"
status=$?

if [ "$status" -ne 0 ] && [ -t 0 ]; then
  echo
  echo "The runner stopped with exit code $status."
  printf 'Press Enter to close...'
  read -r _ || true
fi

exit "$status"
