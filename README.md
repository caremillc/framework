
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
