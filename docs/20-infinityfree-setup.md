# InfinityFree test-site setup

> For an existing 004 store use the two-stage upgrade below. Fresh installation instructions apply only to empty databases. See the [005 upgrade guide](23-prefixed-keys.md).


Prepared **5 December 2026**. This is a separate hosted testing option. The local PHP/MySQL project, existing accounts and store records remain unchanged. No website has been uploaded or hosting account configured by this preparation.

## Files to use

| File | Destination |
| --- | --- |
| `outputs/marto-infinityfree.zip` | Extract on your computer. Upload its **contents** to the domain's `htdocs` folder. |
| `outputs/marto-infinityfree-schema.sql` | Import once into a **new empty hosted database** using InfinityFree phpMyAdmin. Do not upload it to htdocs. |
| `work/private/infinityfree-access.md` | Your new hosted Admin sign-in details. Keep on your computer; never upload. |
| This guide | Keep on your computer. |

Do not use `marto-hosting.zip` here: that is the older Vercel container package. Do not upload the full source/knowledge-base ZIP, work, references, docs, tests, scripts, outputs, backups, .git or your local database.php.

The InfinityFree ZIP contains 22 allowlisted files: the four public PHP entry points, assets, robots.txt, protected server code, a placeholder hosting config and access-control files. There are no local passwords, source documentation, SQL exports, runtime logs, session files or product/customer records in it.

## 1. Check the database engine before choosing this as the school deployment

InfinityFree markets “MySQL 8.0 / MariaDB 11.4”; the actual server depends on its infrastructure. In its phpMyAdmin SQL tab, run:

```sql
SELECT VERSION();
```

Your agreed school stack is actual MySQL. **MariaDB is a different database installation/product, even though it supports many of the same PHP interfaces.** If the result contains MariaDB, keep your local MySQL setup as the school baseline and obtain the instructor/project decision before treating that hosted engine as compliant. This package does not claim teacher approval or silently enable MariaDB: `allow_mariadb` defaults to false. If explicitly approved for the hosted testing copy, that option can be set to true; actual MariaDB compatibility still needs live testing. No local database migration is performed.

## 2. Create the hosted database

In InfinityFree's control panel, open **MySQL Databases** and create a NEW database for this test website. Record the exact hostname, full database name and username. Use the database password identified by that panel (the provider documentation describes it as the hosting/control-panel/FTP password, not your marto app password). Do not use localhost, 127.0.0.1, port 3310 or the database password from your laptop.

Open this new database in phpMyAdmin and import `marto-infinityfree-schema.sql` from your computer. Check that all 16 tables appear. The script creates one new Admin, four categories and store settings. Products, transactions and uploaded photos start empty. It does not contain your local test records or local accounts.

**Import only once into an empty database.** This SQL is not an update/migration or a backup restore. It deliberately contains no DROP statements, no destructive reset and no local database name. For future app updates, preserve the hosted database and account hashes. Never reimport this file over a populated store.

## 3. Enable HTTPS

Use InfinityFree's SSL certificate setup for the domain and confirm the site's `https://` URL has a valid certificate before signing in. The package redirects HTTP to HTTPS, uses Secure/HttpOnly/SameSite session cookies and refuses plain-HTTP PHP access if the redirect rules are unavailable. Disabling HTTPS is not a workaround for login problems.

Browser-to-site HTTPS is distinct from database transport. InfinityFree's administrator documents that its internal database service does not support database TLS and is accessible only inside its network. This package therefore has a **provider-specific, explicitly acknowledged internal non-TLS exception**, restricted to `sql<number>.infinityfree.com`, `.epizy.com` or `.byetcluster.com` on port 3306. It cannot be used to connect unencrypted to an arbitrary external database. The existing local and Vercel source behavior is unchanged; Vercel still requires verified database TLS.

If the panel provides a different hostname, stop and review the configuration rather than weakening the hostname check. Use invented test data for the hosted review. Actual account credentials, database transport and provider availability still require live verification.

## 4. Fill in the hosted settings

Extract `marto-infinityfree.zip` on your computer. In the EXTRACTED copy, edit `private/config/hosting.php` with VS Code. Keep its PHP guard and quotes intact. Replace only these four placeholders with the values from your hosting panel:

- host
- database
- username
- password

If a password contains a single quote or backslash, escape it correctly for the PHP single-quoted string (`\'` or `\\`). Do not put actual credentials in `deploy/infinityfree/hosting.example.php`, Git, chat, screenshots or the school source package.

After reviewing section 3, set `allow_provider_database_without_tls` to `true` only for this provider's internal connection. Keep `allow_mariadb` false unless the separate decision in section 1 is resolved. `allow_registration` defaults to false; set it true temporarily if group mates need to request accounts, then approve each pending Cashier in Team and turn registration off again.

No `.env`, shell access, Docker, Node, Composer, XAMPP upload or public installer is required on the host.

## 5. Upload the website files

In File Manager or FTP, select the domain's **htdocs** folder. Upload ALL files and folders from inside the extracted website ZIP, including hidden `.htaccess` files. Do not create an extra nested `marto-infinityfree` folder and do not upload the ZIP itself as the website.

Expected layout:

```text
htdocs/
├── .htaccess
├── index.php
├── api.php
├── receipt-image.php
├── product-photo.php
├── robots.txt
├── assets/
│   ├── app.js
│   └── style.css
└── private/
    ├── .htaccess
    ├── config/hosting.php
    ├── config/.htaccess
    ├── includes/                 # PHP rules and views, not directly web-accessible
    └── storage/logs/             # Protected generic error diagnostics
```

The additional `.htaccess` files inside private subfolders are intentional; upload them too. InfinityFree requires files inside htdocs, so private files cannot use the local outside-document-root layout. The root path allowlist, private-folder deny rules and PHP entry guards protect this host-specific layout. Do not remove these rules to troubleshoot an error.

If a provider welcome page remains, visit `https://YOUR-DOMAIN/index.php` and check that the files are in the correct domain's htdocs, not a subfolder. Remove a provider placeholder index.html only after confirming it is the default welcome file, not someone else's website.

## 6. Verify before sharing

These live checks are **not yet executed**; they require your account/domain:

1. Open the HTTPS website. Log in with the NEW details in `work/private/infinityfree-access.md`. The hosted Admin password is intentionally different from your local one.
2. Visit `/private/config/hosting.php`, `/private/includes/bootstrap.php` and `/private/storage/logs/php.log` directly. All must return 403/404, never credentials, source or log content. If protection fails, do not share the site; remove the upload and correct access rules first.
3. Confirm the UI says HOSTED TEST EDITION / Saved on hosting. Data entered here stays in InfinityFree's database; it does not sync back to the laptop.
4. Add a test product and photo, add stock, open a shift, complete a cash test sale, reopen/download its receipt and close the shift. Check that records survive refresh and a second browser session.
5. If staff registration is temporarily enabled, create a Cashier, approve it and verify it cannot open Dashboard, Inventory or Team. Check pending/disabled messages and presence/drawer status.
6. If a generic service reference appears, check the protected `private/storage/logs/php.log` through File Manager. Do not expose it by URL. Verify the four database settings, imported tables, transport acknowledgement and engine choice first. Keep PHP 8.2+ with PDO MySQL, mbstring and GD available.

The provider uses a browser security system; command-line or external automated clients may receive challenges. Same-origin browser testing on the actual site is needed. The package has not been certified for this provider's runtime, limits or availability.

## Updating later

Rebuild from the latest authoritative source:

```sh
python3 scripts/package-infinityfree.py
```

`PHP_BIN` can select a PHP executable when needed. The builder uses PHP only to hash the new hosted password; it never connects to a database, reads local DB credentials or uploads anything. It keeps the same private hosted password file on rebuild. Rebuilding cannot reset a password in an already deployed database.

On updates, back up the hosted database and configured `private/config/hosting.php`. Upload changed runtime files **without overwriting that configured file with the placeholder copy**, and do not reimport the fresh-install SQL. Keep all protection rules. For future schema changes, apply the relevant additive migration through phpMyAdmin after backup.

## Local verification performed

- All 13 PHP files in the generated ZIP passed syntax checks.
- Seven config checks passed: production/secure-cookie defaults, placeholder rejection, explicit internal-transport acknowledgement, external-host/root-user/DSN rejection, test-override rejection.
- Seventeen real Apache/HTTPS checks passed on temporary loopback ports: redirect, public assets, private paths/logs/source/directory/SQL protection, safe generic errors before configuration. A valid local test certificate was trusted only by the test client. System Apache/XAMPP settings were not changed.
- Five fresh-import checks passed on actual local MySQL 9.5.0 in **marto_test only**: 16 tables, clean initial records, unique Admin hash, stock/shift/cash checkout/receipt using the existing PHP rules, and unchanged hashes for all 12 real-store business tables.
- This is not a live InfinityFree test. MariaDB, the provider's PHP/database/session-lock behavior, image limits, SSL and browser security system remain to be verified on the chosen account. No external account was accessed and nothing was uploaded.

## Sources checked 5 December 2026

- [InfinityFree hosting features and engine labels](https://www.infinityfree.com/)
- [Where website files belong](https://forum.infinityfree.com/t/why-do-i-see-the-default-welcome-page/49317/1)
- [Official database connection instructions](https://forum.infinityfree.com/t/how-to-connect-with-mysql/49340)
- [Provider explanation of internal database transport](https://forum.infinityfree.com/t/php-mysql-ssl-connection-does-not-work/41470)
- [Provider explanation of protecting private folders inside htdocs](https://forum.infinityfree.com/t/temporary-file-folder/116186)
- [Provider file-size limits](https://forum.infinityfree.com/t/php-configuration/78148)

- [Provider browser-security behavior](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353)

## Transaction filters and public IDs · 14 December 2026

For an existing hosted installation see [document 22](22-transaction-filters-and-ids.md) for the one-time migration and update ZIP. Preserve hosting.php and existing records. Hosted MariaDB compatibility remains unverified.
