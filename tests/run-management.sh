#!/bin/sh
# Destructive only to marto_test. No store database or local service changes.
set -eu
cd "$(dirname "$0")/.."
export MARTO_TEST_DATABASE=marto_test
if [ -n "${PHP_BIN:-}" ]; then php_runtime="$PHP_BIN"; elif command -v php >/dev/null 2>&1; then php_runtime="$(command -v php)"; else php_runtime=/Applications/XAMPP/xamppfiles/bin/php; fi
PHP_BIN="$php_runtime" sh tests/run.sh
for test in group_feedback.php rollback-demo.php transaction-checks.php concurrent-checkouts.php reporting.php public-ids.php prefixed-keys.php; do
    "$php_runtime" "tests/$test"
done
