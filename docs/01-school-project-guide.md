# WS101 school project guide

> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Status: **Required** where explicitly stated below. This is an organized paraphrase of the [original instructor PDF](../references/WS101-final-project-guide.pdf), not a replacement for it. The PDF contains 13 physical pages despite its printed footer numbering. References below use section names to avoid ambiguity.

## Purpose

Build an original, database-driven web application that demonstrates PHP programming, form handling, MySQL relationships and CRUD, validation, authentication, security, error handling and a working backend. A convenience-store POS is one of the explicitly accepted topics.

Use plain PHP, without Laravel or CodeIgniter. Use MySQL and basic HTML/CSS. PDO and MySQLi are both allowed. phpMyAdmin or a similar tool may manage the database. The guide suggests XAMPP or similar and requires README instructions for a fresh XAMPP setup.

## Complete requirement checklist

All final-app statuses below are **Not implemented** at knowledge-base creation. The UI prototype does not satisfy backend requirements.

| ID | Instructor requirement | Planned project evidence; not completed yet |
| --- | --- | --- |
| R01 | PHP variables, data types, conditions and loops | Form processing, totals and record lists |
| R02 | Meaningful arrays | Validated form values, fetched product records, cart input |
| R03 | At least 5 custom functions with parameters and return values, in a separate functions file | Reusable validation, formatting, totals and lookup helpers |
| R04 | Forms processed by PHP; GET and POST used correctly | GET for search/view; POST for login and mutations |
| R05 | Server-side validation on all forms | Required fields, formats, lengths, numbers, dates and email; field errors; retain valid input |
| R06 | Sessions and cookies | Login session plus a harmless preference or remembered username cookie |
| R07 | Basic file handling | Error logging; optionally CSV export or product images |
| R08 | At least 3 related MySQL tables | Proposed users, categories, products, sales and sale_items, with extensions as needed |
| R09 | Appropriate types, primary keys and foreign keys | ERD and SQL schema; an actually used one-to-many relationship |
| R10 | Full CRUD on at least 2 main tables | Proposed products and categories; deletion policy needs explicit demonstration |
| R11 | JOIN query that displays related data | Products with category names; sales with cashier details |
| R12 | Search or filter in a list view | Product name/SKU/category search |
| R13 | try/catch or equivalent for database operations; friendly errors | Controlled failure path with no raw SQL errors or stack trace |
| R14 | Technical errors written to a log file | Error log stored outside public access |
| R15 | Registration, login and logout | A demonstrable registration flow plus login/logout; registration policy remains open |
| R16 | password_hash() and password_verify() | Hashed password storage and verified login |
| R17 | At least 2 roles with different access; block non-admin access to admin pages | Admin and Cashier checks on pages and submission endpoints |
| R18 | Prepared statements | Use prepared statements consistently, especially every query with user input |
| R19 | htmlspecialchars() output escaping | Escape user-controlled text wherever rendered in HTML |
| R20 | Organized, consistent code and folders | Central config, reusable includes, clear module files and meaningful naming |
| R21 | Tested/debugged with test cases or a test log | At least 15 cases covering normal behavior, invalid input and security |
| R22 | Exported .sql database | Schema and safe sample data, proven importable on a clean setup |
| R23 | README and manuscript | Setup, test admin login, feature list; proposal and final manuscript |

Additional details in the technical sections: confirm before deletion; regenerate session ID on login and destroy the session on logout; keep database credentials in one config file; handle empty results, missing records, duplicate entries and failed uploads when uploads exist. Reuse headers, footers, connection code and functions. Comment important or complex logic.

## School milestones

These are **course weeks**, not dated promises. Actual dates will be announced in class.

| Week | Working progress expected |
| --- | --- |
| 1 | Team formation if allowed; 2–3 project ideas |
| 2 | Proposal, initial table list, local environment and folder |
| 3 | Organized files, custom functions and arrays demonstrated |
| 4 | Main HTML/CSS forms processed by PHP |
| 5 | Validation, sessions/cookies and file handling started |
| 6 | Database design/ERD and tables |
| 7 | Sample data, tested SQL and a central connection file |
| 8 | Create/read/update/delete SQL tested |
| 9 | Foreign keys, JOIN and ERD relationships |
| 10 | First PHP CRUD module working |
| 11 | First full CRUD module; second started |
| 12 | Two complete CRUD modules, validation, search/filter and delete confirmation |
| 13 | Friendly errors, try/catch and error log |
| 14 | Integrated modules and consistent navigation; prefinal check |
| 15 | Registration/login/logout, hashes and protected pages |
| 16 | Role restrictions, prepared statements and escaping |
| 17 | Feature-complete app, test log, fixes, manuscript draft and README |
| 18 | Final presentation and live demonstration |

At each Saturday check, bring a running project, updated checklist and explainable source files. The guide says missed checks receive zero unless coordinated with the instructor according to course policy.

## Assessment priorities

Saturday checks: functionality **80%**, coding standard **10%**, submission time **10%**. Manuscript rubric: grammar **20%**, organization **40%**, completeness **40%**.

Suggested final scoring, which the instructor may adjust:

| Criterion | Points |
| --- | ---: |
| Functionality | 30 |
| Database design | 15 |
| Validation and error handling | 15 |
| Authentication, roles and security | 20 |
| Code and file structure | 10 |
| UI and usability | 5 |
| Presentation and questions | 5 |
| Total | 100 |

## Required deliverables and integrity

Submit the proposal, complete working source folder, SQL export with sample data, README, proposal/final manuscript and live presentation. See [submission details](09-submission-and-presentation.md).

The project must be original. Tutorials, documentation, snippets and AI help are allowed for learning, but students must understand and explain every line used. Every team member must contribute and be able to explain the project. Prepare for live code changes and questions about the schema and security choices. Keep backups and do not present unexecuted tests as passing.

## What the guide does not decide

It does not specify exact software versions, PDO versus MySQLi, the registration policy, permission for a particular JavaScript approach, receipt format, payment integrations or a POS-specific schema. Those are implementation decisions, not extra school mandates.
