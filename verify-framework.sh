#!/usr/bin/env bash
# Run from the framework repository root, not from the extracted overlay.
set -euo pipefail
test -f composer.json && test -f vendor/autoload.php && test -f vendor/bin/phpunit
composer dump-autoload
composer check-platform-reqs
php vendor/bin/phpunit tests/Unit/Security/Integration
php vendor/bin/phpunit
composer check
composer audit
if [[ -f composer.lock ]]; then
    composer audit --locked
else
    echo "No framework composer.lock: installed dependency audit ran; locked audit not applicable to this library."
fi
echo "Framework security verification completed."