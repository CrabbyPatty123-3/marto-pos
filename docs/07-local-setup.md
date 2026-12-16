# Local setup: MySQL, phpMyAdmin and PHP

> Back up legacy stores and pause writes before running the migration. The current local store is already converted. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Last inspected: **24 November 2026**, on this user's Apple Silicon Mac. This document records read-only findings and a future setup procedure. No database was created, imported or modified, and no service was started/stopped during this inspection.

## Current running setup — 27 November 2026

The existing local services were started and checked. Use [Local quick start](17-local-quick-start.md) for the current workflow. PHP serves port 8000, actual MySQL uses 3310, and phpMyAdmin uses 8081, all bound to 127.0.0.1. Existing records are preserved. No fresh installation is needed. The audit and proposed setup steps below are retained as historical context.

## Selected direction

The user has selected **standalone MySQL + phpMyAdmin**. MySQL is the database; phpMyAdmin is its browser-based administration interface. Neither replaces PHP, which runs the POS backend. phpMyAdmin itself also needs PHP and a web server. [Official requirements](https://docs.phpmyadmin.net/en/latest/require.html)

XAMPP is optional. Its PHP/Apache components can technically connect to a separately installed MySQL server while bundled MariaDB stays stopped; phpMyAdmin allows an explicit database host and port. [Connection configuration](https://docs.phpmyadmin.net/en/latest/config.html)

The intended direction is to avoid requiring XAMPP for the project. The separate MySQL installation is already present, but standalone PHP/web-server and phpMyAdmin provisioning remains to be settled and tested. No installations, uninstalls or service changes were performed when recording this decision. The XAMPP findings below remain an inventory of existing software, not the chosen database stack.

## Is another XAMPP download necessary?

**No. XAMPP is already installed at `/Applications/XAMPP`.** Its PHP executable ran successfully. The project guide allows XAMPP or similar and expects README instructions for a fresh XAMPP install; it does not require installing a second copy.

| Component | Observed state |
| --- | --- |
| Mac architecture | arm64 |
| XAMPP location | `/Applications/XAMPP` |
| XAMPP manager | `/Applications/XAMPP/manager-osx.app` exists |
| XAMPP PHP | `/Applications/XAMPP/xamppfiles/bin/php`, PHP 8.2.4 CLI; executable ran |
| PHP database modules | PDO, pdo_mysql and mysqli are present |
| Other useful PHP modules | mbstring, fileinfo, session, GD and JSON are present |
| XAMPP database client | Reports MariaDB 10.4.28, x86_64 |
| Separate database client | `/usr/local/mysql/bin/mysql`, reports MySQL 9.5.0 for arm64 |
| Shell `php` command | Not found on the inspected PATH; the full XAMPP path works |
| Running services | Checked: no listeners on localhost ports 80, 443, 3306 or 3307; XAMPP status reports services stopped |
| Database credentials and PHP-to-database connection | Not verified; servers were stopped at the audit; MySQL is now selected |

The installed XAMPP PHP executable is x86_64 but successfully runs on this Mac. That does not by itself prove Apache or database compatibility. Client version output does not prove that the matching database server is running.

## MySQL versus XAMPP's database

The guide names MySQL. Apache Friends documents that XAMPP bundles **MariaDB rather than MySQL**. They are distinct database engines. The school's reference to XAMPP suggests MariaDB may be expected in class, but it does not explicitly settle that interpretation. [Official XAMPP macOS FAQ](https://www.apachefriends.org/faq_osx.html)

Previously considered bundled setups (historical alternatives, not the current database choice):

| Option | Advantages | What to verify |
| --- | --- | --- |
| XAMPP PHP/Apache + the separate MySQL installation | Matches the guide's named MySQL engine | PHP driver connection, permissions, versions and how to provide a fresh-XAMPP reproduction path |
| XAMPP PHP/Apache + bundled MariaDB | One bundled local environment, familiar classroom workflow | Instructor acceptance of MariaDB under the MySQL wording; dump compatibility |

**Current decision:** use actual MySQL with phpMyAdmin. Validate the existing MySQL installation and choose/test PHP and a web server. Bundled MariaDB is not selected.

No reinstall or upgrade was performed. Exact versions remain unpinned until the selected combination is tested. Current installers and platform support should always be checked on the [official download page](https://www.apachefriends.org/download.html), not an old tutorial.

## Next setup steps, when implementation is authorized

1. Select and verify PHP/web-server provisioning for the chosen MySQL + phpMyAdmin setup.
2. Identify running Apache/database services and ports without altering them.
3. Check the chosen server version and establish a working connection using the chosen PHP executable.
4. Create a dedicated local project database and application account with appropriate permissions; avoid embedding a database administrator account in the application.
5. Create the PHP scaffold and config example, with the real local config excluded from sharing.
6. Execute a disposable prepared-statement and transaction test against the chosen database.
7. Import the project schema/sample data when they exist.
8. Configure a local URL that serves `app/public` only.
9. Verify login, both roles, CRUD and checkout, then repeat with internet disconnected.
10. Record exact commands, versions, URLs, setup errors and solutions here and in the final README.

Keep this project in its current folder. If Apache needs an alias/virtual host to serve it, configure that during setup rather than moving the knowledge base into a public `htdocs` directory.

## Optional PHP development-server route

After `app/public` exists and database configuration is complete, XAMPP's PHP executable could serve the app locally without Apache:

```sh
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8000 -t app/public
```

This is a **future local-development command**, not a working final-app instruction today. The selected database service must still run independently. The final submission must include a tested XAMPP/Apache route if that is the instructor's demonstration environment.

## Fresh-computer README checklist

- Exact tested XAMPP/PHP/database versions and required extensions.
- Where to extract the project and which directory is served.
- Which services to start and how to detect port conflicts.
- How to create/import the database and configure credentials.
- Local application URL and safe test Admin/Cashier accounts.
- Any required writable log/upload directories and permissions.
- How to reset only disposable demo data without deleting unrelated databases.
- Verification steps and troubleshooting for a fresh install.

The preserved static prototype runs separately with `npm start` as explained in [its README](../prototypes/marto-ui/README.md). It cannot validate the future PHP/MySQL setup.


## Readiness audit — 24 November 2026

**Result: project planning and installed components are prepared; the complete local runtime is not yet verified.**

Checks performed without starting/stopping services or changing configuration:

| Check | Result |
| --- | --- |
| Project knowledge base | 19 Markdown files; no broken local Markdown links |
| Packaged snapshot | ZIP integrity check passed; original PDF, screenshots and prototype present |
| Prototype checks | All 4 model tests pass; application JavaScript syntax check passes |
| XAMPP PHP | PHP 8.2.4 executes; PDO mysql driver available |
| Apache configuration | `httpd -t` reports `Syntax OK` |
| Apache/PHP module files | Apache executable, PHP module and document-root index present |
| phpMyAdmin | Entry point and config present; PHP config syntax check passes |
| Local service availability | Ports 80, 443, 3306 and 3307 reject connections; no running web/database service verified |
| Database sockets | Neither `/tmp/mysql.sock` nor XAMPP's configured `mysql.sock` exists |

### Port detail to keep explicit

XAMPP's `my.cnf` sets `[mysqld] port=3307`, but `[client] port=3306`. A TCP client using its default port can therefore miss the bundled server. This is not proof of broken installation; a deliberate alternate server port is valid. The chosen application's connection settings must name the actual port. Unix-socket connections use the socket path instead of the TCP port. No port settings were changed.

Apache is configured to listen on port 80 and serve `/Applications/XAMPP/xamppfiles/htdocs`. The project has not yet been connected to an Apache URL, and the final `app/public` application does not exist yet.

### Remaining readiness checks

1. Database choice is now resolved: standalone MySQL + phpMyAdmin. Select and verify the PHP/web-server runtime next.
2. Start only the intended local web/database services and verify their status.
3. Prove that PHP executes through the intended web server and that phpMyAdmin opens if it will be used.
4. Verify authenticated PHP-to-database connectivity, a prepared query and transaction rollback using isolated test data.
5. Create the project database/application account and local application URL during the implementation setup phase.

Do not label the environment fully ready until these checks pass. No additional XAMPP download is indicated by the checks completed so far.

## Executed v1 environment update

Actual PHP-to-MySQL transactions and rollback, MySQL restart/persistence, clean SQL import and phpMyAdmin login were executed. The original inspection above is historical. `work/runtime-v1` contains the new isolated MySQL data directory and local phpMyAdmin copy. System MySQL data and XAMPP MariaDB configuration were not changed. The application and phpMyAdmin use PHP's loopback development server. No service is configured to auto-start at boot.

phpMyAdmin shows MySQL Community Server 9.5.0 via TCP/IP. Its optional configuration-storage warning concerns extended phpMyAdmin features; basic database browsing and SQL management are available. That optional storage was not installed. Access details stay in the private `work/runtime-v1/access.md`; shareable setup is in document 13.
