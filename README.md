# marto. — POS System (School Proj)

**Existing stores** — [Prefixed keys, migration 005, InfinityFree steps and changed lines](docs/23-prefixed-keys.md). Back up before upgrading.


The first PHP/MySQL version is ready for local review. This is the project home: **the complete existing knowledge base, instructor PDF, approved UI prototype and new application are included together**.

Built and verified **24 November 2026**, Asia/Manila. Plain PHP with PDO, MySQL, HTML/CSS and vanilla JavaScript; no PHP framework. **Current plan (27 November 2026): run locally on this computer.** No Vercel account, hosted database, paid plan or new XAMPP download is needed. Cloud hosting is deferred; its files are retained as optional reference. Start with [Local quick start](docs/17-local-quick-start.md).

## Review now

Open **http://127.0.0.1:8000**. If stopped on this Mac, double-click **Start marto.command**. Use **Stop marto.command** when finished. These launchers manage only the isolated runtime prepared for this project; on a fresh computer follow the setup guide instead.

**Private sign-in:** the old shared demo passwords have been revoked. Open `work/private/app-access.md` on this computer for the replacement account details. That file is excluded from Git, deployment and shareable packages. Old browser sessions will need to sign in again.

Open a shift before completing sales. Admin has catalog, inventory, team, settings, returns and dashboard access; cashier has checkout, own transactions, held sales and shifts. Registration requests a pending cashier account for admin approval.

Sales, stock, receipts, holds and shifts are **saved in MySQL**. GCash/Maya payments are manually recorded, not processed or verified by a payment gateway. **28 November update:** sample products and test transactions were cleared at your request after a private backup. Your accounts, categories and store settings remain. Add your products as Admin; optional uploaded photos stay blank when absent. Startup never resets new records. The distributable SQL starts with a clean sample catalog and disabled accounts.

**MySQL + phpMyAdmin are working.** MySQL uses port 3310; [phpMyAdmin](http://127.0.0.1:8081/) uses port 8081. Its private database login is in `work/runtime-v1/access.md` on this Mac, excluded from sharing. The app currently reuses the installed XAMPP PHP executable; XAMPP Apache and MariaDB remain unnecessary. No new XAMPP download is needed.

Read [Version one: run and review](docs/13-version-one.md) for installation, persistence, architecture, demo steps and limitations. [Verification](docs/14-verification.md) records 44 database checks, 33 HTTP checks and a successful fresh SQL import. This is a first implementation for review, not a claim of completed manuscript or instructor acceptance.

## Fresh setup

Install PHP 8.2+ (PDO MySQL, mbstring, GD, sessions) and actual MySQL 8.0.16+. Create an empty database and dedicated local account, copy `app/config/database.example.php` to `database.php`, and fill in your connection details. From this project folder:

```sh
php scripts/install.php
php -S 127.0.0.1:8000 -t app/public
```

The local installer generates random private passwords in `work/private/app-access.md`. Alternatively import `database/marto-v1-demo.sql` into an empty database instead of running the installer; exported accounts are disabled until assigned new private passwords with the CLI tool described in document 15. Serve **app/public only**. Do not serve the knowledge base, credentials, runtime or logs. See [full setup instructions](docs/13-version-one.md#fresh-computer-setup).

For a fresh XAMPP installation, use its PHP executable with these same commands and connect it to standalone MySQL using the configured port. Keep its bundled MariaDB stopped. On macOS the usual executable is `/Applications/XAMPP/xamppfiles/bin/php`; on Windows use the PHP executable under your XAMPP installation. Apache may alternatively serve `app/public` as its document root. That Apache/Windows variant is documented for the course but has not been executed here; the tested setup uses the PHP development server on macOS.

## Group-testing update — 1 December 2026

Cash Enter now opens payment confirmation; press Enter again to save or Esc to cancel. Open a shift to see the catalog. Cards show stock counts/low-stock warnings, contained photos and compact details. Admin can restock from Running low and manage staff presence, drawers and deletion. Function-key shortcuts are removed. Existing store records are preserved. Read [the change guide and tests](docs/19-group-testing-changes.md).

On another existing installation, back up and run `php scripts/migrate.php` after updating source. Fresh setup includes all 16 tables.

## Knowledge-base index

| Document | Purpose |
| --- | --- |
| [01 · School project guide](docs/01-school-project-guide.md) | Plain-language interpretation, all 23 checklist items, grading and school milestones |
| [02 · System requirements](docs/02-system-requirements.md) | Scope, priorities, functional and quality requirements |
| [03 · UI design](docs/03-ui-design.md) | Approved palette, layout, components, keyboard controls and responsive behavior |
| [04 · Workflows and permissions](docs/04-workflows-and-permissions.md) | Checkout, receipts, stock, shifts, returns and role boundaries |
| [05 · Technical plan](docs/05-technical-plan.md) | Plain PHP/MySQL architecture, code organization, security and consistency |
| [06 · Database design proposal](docs/06-database-design.md) | Candidate tables, relationships, business rules and deletion policy |
| [07 · Local setup](docs/07-local-setup.md) | Existing XAMPP/MySQL findings, environment choices and future setup checklist |
| [08 · Testing and acceptance](docs/08-testing-and-acceptance.md) | Test plan, acceptance gates and honest current verification status |
| [09 · Submission and presentation](docs/09-submission-and-presentation.md) | Deliverables, manuscript, demonstration sequence and evidence |
| [10 · Implementation roadmap](docs/10-implementation-roadmap.md) | Small implementation phases and completion criteria |
| [11 · Decisions and open questions](docs/11-decisions-and-open-questions.md) | Confirmed choices, proposals, unresolved questions and changes |
| [12 · Sources and maintenance](docs/12-sources-and-maintenance.md) | Source provenance, document ownership and update procedure |
| [13 · Version one](docs/13-version-one.md) | Current feature list, setup, credentials, architecture and review guide |
| [14 · Verification](docs/14-verification.md) | Original v1 test results and browser evidence |
| [15 · Hosting and privacy](docs/15-hosting-and-privacy.md) | Public/private boundaries, private login, hosted configuration and deploy steps |
| [16 · Hosting verification](docs/16-hosting-verification.md) | Security preparation test evidence and deployment limits |
| [17 · Local quick start](docs/17-local-quick-start.md) | Current start/stop steps, private login locations and where data is stored |
| [18 · Product photos and cleanup](docs/18-product-photos-and-cleanup.md) | Manual admin photos, blank defaults, private backup and verification |
| [19 · Group testing changes](docs/19-group-testing-changes.md) | Fifteen requested refinements, migration and verified test coverage |
| [20 · InfinityFree setup](docs/20-infinityfree-setup.md) | Separate upload ZIP, fresh hosted SQL, privacy and setup verification |
| [21 · Management reports and transactions](docs/21-management-reports-and-transactions.md) | Filters, date-based sales reports, transaction audit and professor rollback demo |

## Folder map

```text
POS System (School Proj)/
├── README.md, AGENTS.md
├── Start marto.command, Stop marto.command
├── app/
│   ├── public/             # Only this directory is web-served
│   ├── includes/           # PHP rules and reusable views
│   ├── config/             # Example config; local secret excluded from ZIP
│   └── storage/            # Private logs/sessions; runtime content excluded
├── database/               # Schema, sample products, clean SQL export
├── scripts/                # Installer, local launcher and safe demo export
├── tests/                  # Isolated MySQL and HTTP checks
├── docs/                   # Full Markdown knowledge base, templates, evidence
├── references/             # Unchanged instructor PDF
├── prototypes/marto-ui/    # Preserved approved static UI prototype
├── outputs/                # Shareable project ZIP
└── work/                   # Private local runtime; never submit
```

## Preserved prototype

`prototypes/marto-ui` remains the original HTML/CSS/JS demonstration. Run `npm start` there (Node 18+) and open port 4173. It uses temporary memory and a role preview switch. Those are mock behaviors; the PHP application uses real authentication and MySQL storage. Node is not required by the PHP app. The hosted prototype was not republished.

## Package and school work

`outputs/marto-hosting.zip` is the app-only Vercel deployment package; it excludes the knowledge base, SQL, scripts, tests, credentials and all runtime data. `outputs/marto-source-and-knowledge-base.zip` keeps the school source, safe SQL and documentation together. It is not the website upload. Generate both with `python3 scripts/package.py`.

Read [hosting and privacy](docs/15-hosting-and-privacy.md) before deployment. Old local project ZIPs are archived under `work/private/legacy-artifacts`; do not deploy them. Public hosting and its database still require configuration and verification.

Complete team/section details, proposal/manuscript and classroom demonstration using the existing templates. Assignment requirements come from the PDF; v1 implementation defaults are documented separately from explicit user decisions.

## Date grouping and password controls — 5 December 2026

Transactions and Dashboard recent transactions now have clear Philippine-date dividers, newest first. Sign-in and registration password fields have independent eye buttons to show/hide the typed value. Passwords start hidden. Refresh the browser to load the controls. No database migration is needed. [Verification](docs/14-verification.md#date-grouping-and-password-controls--5-december-2026).

## InfinityFree testing package — 5 December 2026

An optional provider-specific upload package is prepared; nothing has been deployed. Read [InfinityFree setup](docs/20-infinityfree-setup.md) before uploading. Extract `outputs/marto-infinityfree.zip`, configure its private hosting settings, and upload its contents to htdocs. Import the separate `outputs/marto-infinityfree-schema.sql` only into a new empty hosted database. New hosted Admin details are private in `work/private/infinityfree-access.md` and differ from local logins.

Verify the provider's actual database engine first: MariaDB is not the agreed actual MySQL school setup and requires a separate decision. Local operation and Vercel TLS requirements remain unchanged. Rebuild the provider package with `python3 scripts/package-infinityfree.py`. The generated package protects private files inside htdocs because the provider does not allow the original outside-document-root layout. Live provider verification remains pending.

## Management filters and sales reports — 6 December 2026

Refresh the running local website. Management pages now have dropdown filters (except Store settings). Dashboard includes selectable dates/payment types, totals and a daily sales summary. Existing checkout/refund/stock transactions were strengthened and verified with rollback and simultaneous checkout tests. No migration or data reset is needed.

Read [the change guide and professor rollback demonstration](docs/21-management-reports-and-transactions.md). The demo uses only disposable marto_test; your local store remains separate. Source and hosting archives are refreshed, but no GitHub push or deployment was performed.

## Transaction filters and public IDs · 14 December 2026

Transactions supports payment and date filters and receipt search. Existing installations need migration 004 before using this release. Follow the [upgrade and verification guide](docs/22-transaction-filters-and-ids.md).
