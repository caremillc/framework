#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
test -f composer.json && test -f vendor/autoload.php && test -f vendor/bin/phpunit
php tools/release/check-package.php
composer validate --strict
composer check-platform-reqs
composer dump-autoload --optimize --strict-psr --strict-ambiguous
php tools/release/self-test.php
php tools/release/api-snapshot.php check
php vendor/bin/phpunit --fail-on-warning --fail-on-risky --fail-on-deprecation
composer check
composer audit
if [[ -f composer.lock ]]; then
    composer audit --locked
fi
echo "Framework release verification passed."
