# Laravel 13 upgrade verification

Date: 2026-12-17

Status: dependencies and application compatibility changes implemented. Automated checks passed; full business-flow QA is still required before production deployment.

Follow-up reconciled 2026-12-19: the user confirmed login works and the visible warning is gone; other manual tests are ongoing and are not recorded as a complete pass. The subsequent log review found one default-`forge` database authentication error in a web request; database access and home/login requests succeeded during that review without a new log entry. Its original trigger was not established. Verification counts below remain the 2026-12-17 results, not a fresh test run today. Resume using [the roadmap](TRSP_ROADMAP.md).

## Runtime and packages

| Component | Before | Installed |
| --- | --- | --- |
| PHP requirement | ^8.1 | ^8.3 |
| Laravel | 10.48.9 | 13.48.0 |
| Carbon | 2.72.3 | 3.15.2 |
| Sanctum | 3.3.3 | 4.5.0 |
| Tinker | 2.9.0 | 3.2.0 |
| Intervention Image | 3.7.2 | 3.11.10 |
| Migrations generator | 7.0.7 | 7.4.0 |
| Collision | 7.10.0 | 8.9.6 |
| PHPUnit | 10.5.20 | 12.5.50 |
| Laravel Ignition | 2.6.0 | 2.12.1 |
| Nette Schema | 1.3.0 | 1.4.0 |
| Nette Utils | 4.0.4 | 4.1.6 |

Composer resolved 9 installations, 99 updates and 5 removals across direct and transitive dependencies. The installed set works on both the existing PHP 8.3 CLI and PHP 8.4 Apache installation. A PHP downgrade is unnecessary for this upgrade.

## Application changes

- Reviewed the cumulative Laravel 11, 12 and 13 upgrade guides while retaining the existing application structure, routes and Blade UI.
- Changed both password-reset OTP expiry checks to compare the current time with the issue time plus two minutes. This avoids Carbon 3 signed-difference behavior and preserves rejection after the actual expiry deadline.
- Preserved integer, absolute day differences in the active last-login report.
- Updated Sanctum middleware keys and switched the application CSRF middleware parent to Laravel 13's `PreventRequestForgery`; existing route references to the application middleware remain valid.
- Moved global helper autoload entries into the regular Composer autoloader so they are available when production dependencies are installed without development packages.
- Corrected the OfferController namespace casing and excluded the unused duplicate `UserController1.php` from the optimized class map. The active UserController is retained.
- Deferred shared view data queries until a view renders, once per application instance, so Artisan and isolated tests can boot without querying application tables. Missing User-Agent values are handled as strings.
- Replaced the footer's global number-conversion function with a local closure to allow repeated rendering in one PHP process.
- Updated PHPUnit configuration for PHPUnit 12, with forced SQLite memory, array cache/session and test-only key/URL settings. The feature-test base refuses to build fixtures on any other database.
- Updated planning references and AGENTS.md to the canonical `documentation/planning/` location.

## Verification

| Check | Result |
| --- | --- |
| PHP 8.3.28 PHPUnit suite | 18 tests, 42 assertions passed |
| PHP 8.4.15 PHPUnit suite | 18 tests, 42 assertions passed |
| Composer manifest validation | Passed |
| Platform requirements on PHP 8.3.28 | Passed |
| Platform requirements on PHP 8.4.15 | Passed |
| Composer security audit during installation | No vulnerability advisories found |
| Package discovery | Passed |
| Route discovery | 636 routes; POS shipping route registered |
| PHP 8.4 syntax checks | 338 application, route, migration, seeder and test files; no issues |
| Blade compilation | Passed |
| Apache GET /royal/ | HTTP 200; no deprecation/fatal-error text in response |
| Apache GET /royal/login | HTTP 200; no deprecation/fatal-error text in response |
| Apache GET /royal/cart/show | HTTP 200; no deprecation/fatal-error text in response |

The automated suite covers the homepage, empty-cart rendering and checkout rejection, existing-password login, valid/expired frontend and backend reset OTPs, Sanctum bearer tokens, POS shipping authentication and server-side weights, 1kg/2kg shipping boundaries, payment-specific free shipping and WebP encoding/decoding.

Tests use selected existing migrations as SQLite fixtures, plus a minimal offers table because the workspace has no offers migration. MySQL full-text index creation is omitted only in the test schema grammar; full-text search is not covered. Legacy migrations also contain an unrelated duplicate primary-key declaration in the couriers migration, so this suite does not claim a complete fresh-database migration passes.

## Remaining business QA

- On a separate MySQL database copy, verify real product search, category/edition filters, populated checkout and direct orders.
- Create Website and POS orders, including manual shipping zero/nonzero and Auto reset; verify order source, totals, invoices, transactions and stock.
- Verify purchase, return, refund and financial reports against known records.
- Verify spam quarantine and approved conversion to normal orders.
- Exercise payment/courier integrations with sandbox credentials and verify SMS/email delivery separately.
- Review authenticated admin pages and actual upload flows with production-like data.

No migration or reset was run against the configured application database. No live order, payment or courier action was invoked for these checks. Existing .env settings, APP_KEY and database schema were retained.

## Re-running checks

From `C:\wamp64\www\royal\core`:

```powershell
php vendor/bin/phpunit --display-all-issues
& C:/wamp64/bin/php/php8.4.15/php.exe -d xdebug.mode=off vendor/bin/phpunit --display-all-issues
composer validate --no-check-publish
composer check-platform-reqs
php artisan route:list
php artisan view:cache
```

## Rollback reference

The pre-upgrade working copies of composer.json and composer.lock are stored at `.agents/laravel13-before-upgrade/`; these include the user's existing changes before this task. They are dependency rollback references, not a complete source or database backup. Any rollback must pair them with reversal of only this upgrade's source changes, then install the matching locked dependencies. Do not reset the entire repository because unrelated work was already present.

Official references: [Laravel 11 upgrade](https://laravel.com/docs/11.x/upgrade), [Laravel 12 upgrade](https://laravel.com/docs/12.x/upgrade), [Laravel 13 upgrade](https://laravel.com/docs/13.x/upgrade).
