# Hosting preparation and private files

> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

Prepared 24 November 2026 following the user's request to protect private material before public testing. This supersedes v1's shared demonstration passwords and local-only deployment guidance. The PHP/MySQL stack and approved UI are preserved.

## What changed

- The original shared passwords are rejected by login and registration. Existing accounts using those passwords have a CLI rotation tool. On this Mac, replacement details are stored in `work/private/app-access.md` and JSON with owner-only permissions. No replacement password is printed in chat or included in either package.
- Successful login stores a fingerprint of the password hash. A password change invalidates old sessions on their next request, without deleting any sale or basket. Sessions expire after 30 minutes idle or eight hours since sign-in.
- Production mode requires `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and a trusted CA file. It never falls back to the local PHP configuration. Root DB users, malformed DSN components and test-database overrides are rejected. PDO verifies the server certificate and the connection must negotiate TLS.
- Hosted sessions live in the new `web_sessions` MySQL table, with hashed IDs, expiration and per-session advisory locks. The provider must support MySQL `GET_LOCK`/`RELEASE_LOCK`. Production always uses this handler; local testing can opt in using `SESSION_DRIVER=database`.
- Hosted cookies use Secure, HttpOnly, SameSite=Lax and the `__Host-` prefix. Secure does not depend on untrusted proxy headers. The local HTTP mode still works on this computer.
- Hosted registration is off by default. Turn on `ALLOW_REGISTRATION=1` temporarily if demonstrating the school's registration requirement; accounts still require admin approval. Turn it off after onboarding.
- Error output stays generic; diagnostics contain a reference, exception class, numeric code and source basename/line, without SQL text, request values, passwords or full local paths. Hosting diagnostics go to private platform logs. Local logs remain outside the public folder.
- No-index, no-store and security headers are added. No-index is not access control. Login, role and receipt ownership checks enforce access.

## What is public versus private

| Location | Treatment |
| --- | --- |
| app/public/index.php, api.php, receipt-image.php | Executed by PHP; authenticated operations check permissions |
| app/public/assets/app.js, style.css | Browser assets are necessarily visible; they contain no credentials |
| app/includes | Server-side code inside container, outside document root |
| app/config/database.php | Local-only database secret, excluded from hosting/source packages and Git |
| work/private | Owner-only replacement login details; never upload |
| work/runtime-v1 | Local MySQL files and phpMyAdmin configuration; never upload |
| app/storage | Private local logs/sessions; runtime contents excluded |
| docs, references, prototypes, tests, scripts, database | Included only as appropriate in the school source package; excluded from web deployment |
| outputs | Local artifacts, not web-served and ignored by Git |

**Use `outputs/marto-hosting.zip` for deployment.** It contains an exact allowlist of 18 files. It has no knowledge base, SQL dumps, installation scripts, phpMyAdmin, accounts, passwords or runtime data. `scripts/package.py` regenerates both packages and a SHA-256 manifest. The separate `marto-source-and-knowledge-base.zip` retains the requested project knowledge base for school work; do not upload that ZIP as a website.

`.dockerignore` and `.vercelignore` default to excluding everything and explicitly include runtime source. The Dockerfile copies only runtime folders, never `COPY .`. Caddy serves only `/app/public` and allows only the app entrypoints and named static assets. Root `.htaccess` denies the project root on Apache; public `.htaccess` restricts file serving. Apache protection requires AllowOverride; the primary control is the correct document root, not dotfiles alone.

## Local sign-in after this update

Use the same account emails but get the new passwords from **work/private/app-access.md**. Previous chat passwords no longer work. Existing browser sessions will be signed out. Store records are retained.

The database access file `work/runtime-v1/access.md` is for local phpMyAdmin, not app login. Neither file belongs on Vercel. The local server remains loopback-only; this work does not expose it through a tunnel or publish it.

## Hosted setup, in order

1. Create a **separate hosted testing MySQL database** with sample data, not a copy of the local runtime directory. Use a dedicated schema-scoped account. Runtime permissions: SELECT, INSERT, UPDATE, DELETE; setup/migration needs CREATE. Require TLS using the provider's trusted CA. If its certificate is publicly trusted, the image's `/etc/ssl/certs/ca-certificates.crt` bundle is suitable. Otherwise mount the provider CA and set `DB_SSL_CA` to its absolute path; never disable certificate verification.
2. Provision the schema from the private source checkout, using either the installer or disabled-account export. The installer in `APP_ENV=production` requires `INITIAL_ADMIN_EMAIL` and a private `INITIAL_ADMIN_PASSWORD` (16–72 bytes) supplied securely to that one CLI process. It refuses a nonempty database. Remove those one-time variables afterward. It creates one administrator and sample products, not public test-password accounts.
3. Alternatively import `database/marto-v1-demo.sql` into an empty database. Exported sample accounts are **disabled** with randomly generated unrecoverable hashes. Activate the required admin with a new password using `scripts/set-account-password.php email` and the password on STDIN. Do not place it in command arguments or shell history. Use a password-manager pipe or a private temporary file with permission 0600 and remove the temporary file afterward.
4. For an existing v1 database, run `php scripts/migrate.php` once using setup credentials. It adds only `web_sessions`, preserving all store data. Run `php scripts/rotate-demo-passwords.php` if needed. Future password changes use the STDIN command above; it activates the specified existing account, so choose the email deliberately.
5. Set the runtime variables from `deploy/environment.example` in the Vercel project's intended environment. Do not reuse the local database password. Use distinct preview/testing databases if deployments might otherwise alter the same data.
6. Build `Dockerfile.vercel` using Docker/FrankenPHP. It supplies PHP 8.4, PDO MySQL, mbstring and GD, runs as an unprivileged user and uses port 8080. The image defaults to `APP_ENV=production`. Run `scripts/preflight.php` from the private source checkout with the same production database variables; it checks TLS, session schema, required extensions and active private admin credentials. Maintenance scripts are deliberately absent from the web image.
7. Deploy the extracted **app-only** hosting package using Vercel's Container preset. Confirm account/plan availability and costs first. Check HTTPS, private path 404s, login persistence across restarts, roles, checkout/receipt and logging with sample accounts on the actual deployment before sending testers a link. Do not expose phpMyAdmin alongside the application.
8. Update code with later deployments; do not rerun the installer or reimport SQL over tester data. Back up the database before schema changes. Deployment does not automatically run destructive setup scripts.

Vercel's current [PHP container guide](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker) describes Docker/FrankenPHP, environment variables and external persistent storage. This container configuration adapts that approach to this plain PHP project; it does not add a PHP framework. [FrankenPHP image documentation](https://frankenphp.dev/docs/docker/) describes the extension installer and image tags.

## Verification and remaining limits

See [the hosting test record](16-hosting-verification.md). Local PHP/MySQL checks are executed, including sessions shared across two processes. **Docker is not installed on the inspected Mac**, so the container build, Caddy/Apache configuration execution, hosted TLS handshake and Vercel deployment have not been executed. Their configuration is prepared, not declared verified. The project's Git command is also blocked by an unaccepted local Xcode license; no license was accepted or Git history rewritten.

Existing distributed copies cannot be recalled. Old local ZIPs that contained shared-login setup are archived privately; the old passwords are revoked in this project. A recipient running an old independent copy must update it too. No public deployment, paid resource or external secret transfer was performed by this preparation task.

## Separate InfinityFree artifact — 5 December 2026

The `marto-hosting.zip` instructions above are for Vercel/Docker. InfinityFree uses `marto-infinityfree.zip` instead; see [document 20](20-infinityfree-setup.md). Its private configuration/rules/logs must be within htdocs and protected by Apache deny rules and PHP guards. The generated InfinityFree artifact has an explicit provider-internal database TLS exception requiring acknowledgement, plus an engine guard. These exceptions do not alter the local source or original Vercel profile. The full source ZIP includes provider templates/build instructions only, not hosted secrets or generated Admin SQL.
