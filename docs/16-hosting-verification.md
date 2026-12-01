# Hosting preparation verification

> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

Executed 24 November 2026 (Asia/Manila), PHP 8.2.4 / MySQL 9.5.0. All destructive database tests used marto_test; the application store database was not reset.

| Check | Observed result | Evidence |
| --- | --- | --- |
| Existing checkout, stock, returns, permissions and shifts | 44 checks passed | hosting-database-results.txt |
| Existing HTTP pages, auth and receipt exports | 33 checks passed using database sessions | hosting-regression-http-results.txt |
| Environment/TLS configuration rejection, production cookies, registration defaults, redacted logs and password invalidation | 14 checks passed | hosting-configuration-results.txt |
| Private-file URLs, shared passwords, response headers and sessions shared between PHP processes | 24 checks passed | hosting-http-results.txt |
| Export/import | 13 tables and 12 products restored; exported accounts disabled; cash checkout works after test-only activation | hosting-import-results.txt |

The 24 HTTP checks cover 16 blocked paths, including .env, .git/config, README, AGENTS, instructor PDF, docs, schema, installer, tests, private access file, configuration, includes, logs, old ZIP and a parent-directory URL. Those checks used PHP's document root on ports 8002/8003, not an unexecuted claim about Caddy or Apache.

Two separate PHP processes read the same MySQL session. After a test password change, the previously authenticated browser client received HTTP 401. A diagnostic exception containing a unique secret marker was logged without that marker, while retaining a correlation reference. Old shared passwords are denied by code, even if an older database export is accidentally imported.

The app-only archive is built from 18 exact paths; its contents and checksum manifest are checked. A separate source/knowledge-base archive retains school documents without local configuration, runtime secrets, sessions or logs. The new SQL exports disable accounts and replace their hashes with random values; they do not distribute active logins.

## Limits

Docker is absent on this Mac. The Docker image/Caddy config, Apache rules, actual hosted MySQL TLS handshake, Vercel account/plan support and deployed HTTPS behavior remain unexecuted. No public deployment or external database has been provisioned. PHP syntax and local protocol tests do not replace those final deployment checks. The Git executable is blocked by the local Xcode license; no license agreement or history changes were made.

Reproduce from a disposable marto_test database: run tests/run.sh; use tests/reset.php plus tests/session_fixture.php receipt for HTTP fixtures; run tests/hosting.php; start two test PHP servers with MARTO_TEST_DATABASE=marto_test and SESSION_DRIVER=database on 8002/8003; run tests/http_checks.py against 8002 and tests/hosting_http.py. Do not run test resets against real records.

## Original project handoff checks

The additive migration and rotation were executed on the original project. Two old shared passwords were replaced with random private values. Before/after row-count and SHA-256 comparisons matched for categories, products, shifts, baskets, sales, sale items, payments, returns, stock movements and settings. Password hashes and the added sessions table are intentionally outside that comparison.

All 33 original HTTP checks passed again using the replacement local credentials loaded privately, without printing them. Both final ZIPs passed archive integrity checks and scans against the actual private application and database passwords. Local logs/session directories now use permission 0700; files use 0600. Old ZIPs are in the private legacy-artifacts directory.

Git history could not be audited because the system Git executable refuses to run before the Xcode license is accepted. The deployment archive is generated independently from exact source paths and excludes .git, so this limitation does not cause Git history to be uploaded by the provided package. Audit repository history before choosing a Git-based deployment workflow.
