
# Careminate Framework

Careminate is a modular PHP web framework focused on
architectural clarity, developer productivity, reliability,
and secure application development.

## Project status

Careminate is currently in pre-alpha development.

The framework is not yet suitable for production use.

## Requirements

- PHP 8.4 or later compatible PHP 8.x
- Composer 2

## Development installation

Clone the framework repository and run:

    composer install

## Architecture

The framework is developed independently of its
application skeleton.

## License

Careminate is intended to be distributed under
the MIT license.


# Careminate — 053-I Security Audit, Regression Testing and Hardening Consolidation

This is the cumulative overlay of Milestones 053-A through 053-H plus the 053-I integration tests, smoke test, package integrity manifest, verification scripts and acceptance record. Intended for the existing Careminate framework/application at Milestone 052 or later. It is NOT a standalone framework or a replacement for the complete application, vendor/, Composer files, routes, bootstrap or database migrations.

## Inventory

- 65 complete production files from 053-A–H (new or replacement classes).
- 26 unit test classes containing 160 test methods, including 8 new cross-component tests.
- 3 test fixture files, including the new isolated provider/application fixture.
- 9 application security smoke scripts (including the new provider integration smoke).
- Application actions/services/providers and four configuration files.
- Three server/PHP deployment templates.
- Prior milestone integration guides and verification scripts retained in docs/milestones/.
- docs/overlay-provenance.tsv records the source milestone and SHA-256 for each inherited file. SHA256SUMS covers all package files except itself. These unsigned hashes detect content changes, not publisher authenticity.

There were no competing relative production/test paths in the eight overlays; only root README.md and verify-framework.sh overlapped, and each was preserved separately. Earlier files are copied byte-for-byte. Existing intentional breaking changes remain. The complete earlier framework code and runtime configuration were not available to audit.

## 1. Apply safely

First commit or back up BOTH existing repositories. Extract outside the project. Review diffs for all files, including local corrections you have made since the individual milestones. If all A–H overlays are already installed, you may copy only the new 053-I test files/fixture/smoke and verification documents; keep reviewed local changes.

From Git Bash, adjust EXTRACTED to the actual extracted directory:

```bash
EXTRACTED="/c/path/to/careminate-053-I"
bash "$EXTRACTED/verify-package.sh"

cd /c/xampp/htdocs/caremi
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp -R "$EXTRACTED/application/app/." app/
cp -R "$EXTRACTED/application/config/." config/
cp -R "$EXTRACTED/application/tests/." tests/
```

These commands overwrite matching files; review first and merge local modifications instead of blindly replacing them. Keep package verification scripts outside the source directories unless explicitly adding them to the repositories. Do not copy docs/milestones verification scripts on top of the unified scripts. Deployment templates are illustrative and must be reviewed for the actual server; they are not installed into the web root.

Synchronize the development application's Composer path dependency after framework changes. If the installed vendor copy is mirrored rather than linked, refresh it using the existing path-repository workflow (for example `composer reinstall caremillc/framework` on the development app with its lock file), then dump autoload. Verify via ReflectionClass::getFileName() that the application loads the updated source. Do not blindly update dependencies or edit vendor files; review lock changes separately.

## 2. Integration order and compatibility

Read the preserved per-milestone guides; they contain the exact APIs, application-specific instructions and known limitations. This is an overview, not a replacement bootstrap.

### Configuration and providers
- Load environment before any environment-dependent config closure. Keep the existing configuration repository and service providers.
- Evaluate encryption.php, uploads.php (if enabling the optional upload service), and deployment.php with the loaded environment; notifications.php returns a plain array. Retain existing mail config. Set those under their respective config keys before service resolution. Never overwrite or generate production encryption keys automatically.
- Register RateLimitingServiceProvider before resolving MailManager, NotificationManager, or throttled login services. Use shared persistent atomic storage for production where needed. Maintain existing Session, Authentication, Authorization, Encryption, Cookie, Queue, Scheduling, Cache, Log, Database, Deployment and Health registrations and application-specific identity and recipient resolvers.
- Register PrivateUploadServiceProvider after AuthorizationServiceProvider only if enabling the private upload feature and supplying valid configured directory/limit. Keep existing account policies.
- Register `mail.send` → SendMailJob and `notification.send` → SendNotificationJob in the existing trusted application JobRegistry boot integration, exactly once. Do not replace your existing jobs.
- Keep `deploy:check`, `health:check`, `down`, `up` and queue/scheduling commands unchanged. The extended deployment manager supplies additional diagnostics. Add the 053-H ProductionGuard to the HTTP bootstrap as documented; retain CLI diagnostics.
- Set `RequestSizePolicy` explicitly with the intended limit via the container; do not apply the known-size raw body check blindly to multipart/streaming or routes with unknown lengths.
- Configure the actual logger, private storage, upload ownership and application-level query policies. Adding file overlays alone does not install endpoint-level access control or prevent every data leak.

### HTTP middleware
Recommended outer-to-inner order for applicable routes:
1. SecurityHeadersMiddleware.
2. UnhandledExceptionMiddleware.
3. Existing ExceptionHandlingMiddleware (preserve domain mappings; generic production responses).
4. MaintenanceMiddleware.
5. RequestSizeMiddleware where appropriate.
6. SessionMiddleware, SessionIdentityMiddleware, applicable CsrfMiddleware and authorization.
7. Endpoint-specific handler.

Basic authentication applies only to explicitly Basic-protected HTTPS routes, not globally. Its constructor now requires AuthenticationThrottle; migrate manual instantiations. Use SessionLoginAction or loginThrottled for browser login, preserve CSRF and identity re-resolution. Review any existing route ordering, request parser, exception middleware and proxy trust, rather than inserting duplicate middleware. The fallback only catches uncaught errors; it cannot remove secrets rendered by an inner handler.

### Stateful compatibility
- Cache codec changed from PHP serialization to bounded versioned JSON data. Stop/drain old readers/writers; clear only reconstructible cache entries or use a new cache namespace/directory. No arbitrary object deserialization. Do not delete session/rate-limit/scheduling/queue/user state. See 053-F.
- The mail provider requires exact configured sender address AND name. Queue payload keys are strict and mail jobs must fit 64 KiB. Review older jobs before upgrading; don't delete live or failed jobs blindly. Mail-backed notifications consume notification and mail quotas, and no SMTP messages are sent by new tests.
- Notification provider only registers configured built-in channels; custom channels need a deliberate trusted manager integration. Queued notifications must re-resolve enabled recipients.
- File and scheduler checks assume trusted local storage; multi-server atomic storage/locking, worker lease/concurrency and actual filesystem permissions require deployment-specific verification.
- Production guard allows local/development/testing/staging/production, with boolean debug and no debug in staging/production. Existing 052 production PHP >= 8.5.12 requirement is unchanged, despite framework baseline PHP ^8.4. Public and private permission checks are additional gates, not universal proofs. Private POSIX permission check intentionally fails on Windows; use the smoke test for local XAMPP.

## 3. Framework validation

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
composer style:fix
bash "$EXTRACTED/verify-framework.sh"
```

The script checks platform requirements, runs the new cross-component tests and entire PHPUnit suite, runs your existing composer check, and audits installed dependencies plus the framework lock when present. It does not regenerate lock files, suppress failed checks or mark skipped tests as accepted. Review any style-fix diffs. For targeted regression only:

```bash
php vendor/bin/phpunit tests/Unit/Security/Integration
```

The fresh Application fixture registers actual Encryption, Session, Mail, Notification, Queue and Deployment providers, injects a deterministic in-memory RateLimiterInterface and a synthetic recipient resolver and logger, and uses actual JobFactory/JobRunner with SyncDriver. It verifies cross-component sender, recipient, payload and quota behavior without opening SMTP or database connections. It does not exercise the real application bootstrap or the persistent rate-limit store binding. The HTTP integration uses actual PSR-7 factory/middleware with a stub endpoint, not a live web/proxy server.

## 4. Development application validation

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
bash "$EXTRACTED/verify-application.sh"
```

The script audits installed and locked dependencies and runs each of the nine security smoke tests in its own PHP process. The two database-oriented smokes depend on the original 035 accounts migration filename and App models/policies; adjust the test migration path only if you renamed it locally. Requires PDO SQLite, sodium, fileinfo/other platform requirements and Argon2id as appropriate. The tests use isolated in-memory DB/storage or temporary fixtures, not production credentials or outbound SMTP. Review every copied script before running. Also run your existing non-security smoke and acceptance suite; this script is not a replacement for earlier tests.

## 5. Production gates

On staging/production-like systems separately run the enhanced `php careminate deploy:check` and `php careminate health:check`. Ordinary Windows development preflight may fail by design. The smoke suite should still pass. Validate actual web/FPM PHP settings, TLS/proxy behavior, database driver, HTTP edge, private filesystem ownership, logs, workers, scheduler, backup and restore, and non-reconstructible storage. Deploy only from reviewed committed lock files; use the appropriate --no-dev flags in production and audit the resolved/locked packages. Do not run composer update on a production host. No deployment, migration, real SMTP message or server change is performed by this archive.

Use docs/ACCEPTANCE.md to record gates and reviewer evidence. Audit advisories against current dependency data and use OWASP ASVS as a broader review reference. An installed dependency audit is not a code audit or certification.

## 6. Status

All prior overlays were present and assembled. Inherited file hashes were checked; the source paths and package were inspected. PHP and Composer are unavailable in the packaging environment. PHP syntax lint, PHPUnit, PHPStan, application smoke runs, vulnerability audit, actual server tests, and final CI are pending. No full repository checkout or installed dependency lockfiles were available. Neither production readiness nor complete absence of vulnerabilities has been established.



# Careminate 056-R — PHPStan repair for the 28 reported diagnostics

This is a focused corrective overlay for the PHPStan report supplied after Milestone 056-R. It does not advance the milestone roadmap or modify Composer, application bootstrap, CI, PHPStan configuration, or unrelated code.

## Basis and scope

- Base: the uploaded caremi.zip snapshot.
- Applied baseline preference for the affected test files: the latest careminate-056-R.zip overlay, where present.
- 15 files were reported by PHPStan, containing 28 diagnostics.
- 12 PHP files are modified (8 production source files and 4 test files).
- Three reported test files need no direct replacement because their diagnostics depend on the corrected notification return types: NotificationHardeningTest.php, NotificationTest.php and ProviderIntegrationTest.php.
- All original hardening and fail-closed checks are preserved for valid existing use cases. The scheduling resolver additionally rejects invalid class/interface names and incompatible handlers with SchedulingException.
- No ignores, baselines, lowered analysis level or vendor modifications.

## Diagnostic mapping

| Reported group | Diagnostics | Correction |
|---|---:|---|
| Maintenance mode | 2 | Mark active() as impure because the marker can change between reads. Preserve the existing concurrent enable/disable rechecks. |
| Private upload storage | 2 | Move the post-read EOF check into a separately analyzed stream-reading helper. Empty reads at EOF terminate; an empty non-EOF read still fails as a stalled stream. Existing byte caps, declared-size checks, MIME checks, and file publication are preserved. |
| Request size middleware | 1 | Normalize PSR-7 Content-Length header values using array_values() before passing them to the list-typed policy. No header values are removed. |
| Notification dispatch, notification manager, queued notifier and dependent tests | 13 | Import the actual DeliveryResult class in the notification contract and separate param/return PHPDoc tags. Channel and delivery-result array types, plus queued job identifiers, are propagated correctly. |
| Scheduling service provider | 3 | Validate class/interface names, resolve through the existing container, then require ScheduledTaskInterface. Preserve the scheduler's registrations and aliases. |
| Database transaction test | 1 | Assert the exception type/message with PHPUnit and verify rollback and transaction health in finally rather than asserting an already-known boolean. |
| Deployment filesystem test | 3 | Narrow iterator entries to SplFileInfo before accessing file methods. |
| Mail queue round-trip test | 1 | Exercise the existing JobPayload encode/decode path before passing the payload to the typed job handler. |
| Queue retry tests | 2 | Use an integer callback constraint instead of the unavailable PHPUnit isType() method. |
| **Total** | **28** | All reported root causes addressed by design; execution must be verified locally. |

## Applying the correction

Work in the existing framework repository (`C:\xampp\htdocs\caremi\framework`), after reviewing the current local changes:

```bash
cd /c/xampp/htdocs/caremi/framework
git status --short
```

### Option A: patch (prefer this if your current files match)

Extract this package to a temporary directory, then set the path to its patch:

```bash
patchfile="/c/path/to/careminate-056-phpstan-fix/phpstan-fixes.patch"

git apply --check "$patchfile"
```

If that succeeds, apply:

```bash
git apply "$patchfile"
git diff --stat
git diff
```

The patch is relative to the framework repository root, not the application root. The baseline archive files may differ in spacing from your working tree after PHP CS Fixer, and you may have newer local changes. If the check fails, do not force the patch; use Option B.

### Option B: replacement overlay (review before copying)

The package's `framework/src/` and `framework/tests/` contain the 12 complete replacement files at their actual relative paths. Compare each file against your current version, then merge the correction or copy the reviewed replacement. Do not overwrite unrelated local edits. If using this option, do not also apply the patch.

The package intentionally contains no .env, application configuration, credentials, vendor files or unrelated application files.

## Verification

Run from the framework directory:

```bash
composer style:fix
composer analyse
composer test
composer check
composer audit
```

The intended PHPStan result is `[OK] No errors`. That is expected after this targeted repair, not a verified result. If additional diagnostics appear, send the full new PHPStan output; preserve the current strict configuration.

The package contains a source manifest and SHA-256 checksums. Before making local edits, run `sha256sum -c SHA256SUMS` from the extracted package directory to verify package integrity.

## Verification performed when making this package

- All 15 reported paths were located in the uploaded snapshot or its 056-R test overlay.
- The 12 edits were reviewed against the actual implementations, including the queue payload, notification, middleware, transaction and scheduling contracts.
- The generated patch was dry-run and replayed successfully against an isolated normalized copy of the exact selected source files; the result matched every replacement byte-for-byte.
- PHP and Composer are not installed in the preparation environment. PHP lint, PHPStan, PHPUnit and full CI were not executed. No zero-error or release-acceptance claim is made.

# Careminate Milestone 057 — Framework Developer Tools and Code Generation

Additive implementation against the uploaded Careminate 056 application and
056-R recovery snapshot. No existing contract, migration, command, release
number or lifecycle implementation is replaced. The 056 release gate remains
pending independent local QA.

## Contents

- 19 new framework PHP production files in src/Development (generator kind,
  validator, stub repository, exclusive writer, source generator, exceptions,
  provider, abstract command and ten concrete commands).
- 10 PHP templates in src/Development/Stubs.
- GeneratorTest, with 13 regression test methods.
- Application smoke test, installation and verification guidance.

## Install into your existing checkout

Back up or commit the working tree first. Extract this archive outside caremi.
In Git Bash, from your caremi root, set EXTRACTED to the extracted package path:

    EXTRACTED=/path/to/careminate-057
    cp -R "$EXTRACTED/framework/src/Development" framework/src/
    cp -R "$EXTRACTED/framework/tests/Unit/Development" framework/tests/Unit/
    cp "$EXTRACTED/application/tests/Smoke/generators.php" tests/Smoke/

Do not replace bootstrap/app.php or overwrite an existing Development package
without comparing it. Apply the following addition after the existing
ConsoleServiceProvider registration, before application boot:

    use Careminate\Development\GeneratorServiceProvider;

    // Register developer tools only in local/development/testing CLI.
    if (
        PHP_SAPI === 'cli'
        && in_array(
            $application->config()->get('app.environment'),
            ['local', 'development', 'testing'],
            true
        )
    ) {
        $application->register(GeneratorServiceProvider::class);
    }

Add the use statement to the existing import section. Keep all prior service
providers and console routes. The opt-in provider only exposes console commands
in CLI; the application environment gate above is intentionally required in the
application bootstrap. Set APP_ENV=local in your local .env if necessary. Do not
enable this provider in deployed production applications. There are no new
Composer dependencies or database changes.

## Available commands (run from caremi)

| Command | Example class/arguments | Destination prefix |
|---|---|---|
| make:controller | Reports/InvoiceController | app/Http/Controllers |
| make:model | Invoice --table=invoices | app/Models |
| make:middleware | RequestAuditMiddleware | app/Http/Middleware |
| make:provider | ReportingServiceProvider | app/Providers |
| make:command | ReportCommand --name=report:generate | app/Console/Commands |
| make:job | GenerateReport | app/Jobs |
| make:event | InvoiceCreated | app/Events |
| make:listener | SendReceipt --event=App/Events/InvoiceCreated | app/Listeners |
| make:policy | InvoicePolicy | app/Policies |
| make:test | InvoiceFeatureTest | tests/Feature |

Prefix each command with php careminate. All ten support --dry-run and --help
(on its own). For example:

    php careminate make:model Sales/Invoice --table=invoices --dry-run
    php careminate make:controller Reports/InvoiceController --dry-run
    php careminate make:listener SendReceipt --event=App/Events/InvoiceCreated --dry-run
    php careminate make:controller --help

The existing make:migration command is unchanged. It retains its native
snake_case name syntax and does not gain a --dry-run option in this milestone.

Names are ASCII PascalCase segments separated by / or a quoted backslash.
Model table, command name and listener event type must be provided explicitly;
no pluralization, magic discovery, database access or automatic registration.
Models assume the existing ORM defaults (integer incrementing id, timestamps,
empty fillable list); customize metadata before use. A generated controller
returns 501, policy denies, command returns failure, job and listener throw,
middleware passes through, and generated test is incomplete until implemented.
Do not register unfinished code in routes, queues, events, policies or providers.
Generated tests are loaded by PHPUnit directory discovery. No test autoload
change is required for direct PHPUnit discovery.

Return codes: 0 successful creation or dry run; 1 filesystem/template error
or existing destination; 2 invalid name or required option. The existing
console kernel handles invalid command-line syntax and other console failures.
Files are exclusively created, not overwritten. Dry run validates name, template
and current destination, with no directory or source creation. Directory
creation may leave empty directories if a later operation fails. This utility
assumes an exclusively controlled local checkout, not hostile concurrent edits.

## Optional trusted templates

Set development.generators.templates in application configuration, e.g.:

    $application->config()->set('development.generators.templates', [
        'controller' => $application->basePath().'/resources/stubs/controller.stub',
    ]);

Override filenames must be absolute paths, readable, no final symlink, no BOM,
and limited to 64 KiB. Every template must start with the PHP opening tag and
include {{namespace}} and {{class}} plus the required type-specific token:
{{table}}, {{name}} or {{event}}. Unknown tokens fail before any write.
Templates are trusted code authored by the application developer, not user
input, and are checked with PHP's tokenizer parser; this is not a sandbox
or full semantic validation. Use the generated PHPUnit class-loading test and
PHP lint for the default templates.

## QA — run locally

From the framework checkout:

    cd framework
    composer dump-autoload --optimize --strict-psr
    composer style:fix
    php vendor/bin/phpunit tests/Unit/Development
    composer check
    cd ..

From the application checkout:

    composer dump-autoload --optimize
    php tests/Smoke/generators.php
    php careminate list
    php careminate make:model Sales/Invoice --table=invoices --dry-run
    php careminate make:migration --help

The smoke test intentionally attempts a duplicate write; its expected diagnostic
is followed by "Generator smoke test passed." It operates on a disposable
temporary project and does not touch existing app code or the database.
For a generate-and-lint check in a throwaway checkout:

    php careminate make:controller Milestone057/ExampleController
    php -l app/Http/Controllers/Milestone057/ExampleController.php

Existing 056-R dependency and release gates still apply. No 056 acceptance or
PHP runtime QA is implied by this source delivery. PHP/Composer were unavailable
in the authoring environment; archive integrity and structural consistency were
checked, and PHP syntax/semantic checks, PHPStan, PHPUnit and CI are pending.
