#!/bin/bash
# Builds ../SEAS-handover.zip from the last commit, with production vendor packages.
# Usage: COMPOSER_PHAR=/path/composer.phar ./build-handover.sh
set -e
cd "$(dirname "$0")"
PHP="${PHP:-/c/xampp/php/php}"
work="$(mktemp -d)"
git archive --prefix=seas/ HEAD | tar -x -C "$work"
"$PHP" "$COMPOSER_PHAR" install --no-dev --optimize-autoloader --no-interaction --quiet -d "$(cygpath -m "$work/seas")"
rm -f ../SEAS-handover.zip
/c/Windows/System32/tar.exe -a -cf "$(cygpath -w "$(cd .. && pwd)/SEAS-handover.zip")" -C "$(cygpath -w "$work")" seas
rm -rf "$work"
ls -l ../SEAS-handover.zip
