#!/usr/bin/env bash
cd /c/xampp/htdocs/yakin/Project_UKK || exit 1
BIN=$(command -v php)
{
  echo "=== PHP BINARY: $BIN ==="
  "$BIN" -v
  echo "=== LINT ==="
  for f in $(find app database/migrations database/seeders routes tests -name '*.php'); do
    out=$("$BIN" -l "$f" 2>&1)
    case "$out" in
      *"No syntax errors"*) ;;
      *) echo "FAIL $f :: $out" ;;
    esac
  done
  echo "=== LINT DONE ==="
  echo "=== MIGRATE (sqlite temp) ==="
  rm -f /tmp/verify.sqlite; touch /tmp/verify.sqlite
  DB_CONNECTION=sqlite DB_DATABASE=/tmp/verify.sqlite "$BIN" artisan migrate --force 2>&1
  echo "=== MIGRATE EXIT: $? ==="
  echo "=== TEST ==="
  "$BIN" artisan test 2>&1
  echo "=== TEST EXIT: $? ==="
} > storage/verify-report.txt 2>&1
echo "REPORT WRITTEN"