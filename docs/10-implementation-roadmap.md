# Implementation roadmap

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Status: **Proposed sequence**, separate from the instructor's course-week schedule. No implementation phase below is authorized merely by the existence of this plan.

## Phase 0 — Reference and decisions

**Completed:** approved visual reference, runnable static prototype, organized knowledge base, original source PDF and installed-software inspection.

**Database choice resolved:** MySQL + phpMyAdmin.

**Next:** verify the PHP/web-server/MySQL environment and confirm PDO/MySQLi, small-JavaScript use, registration policy, deletion demonstration and version-one feature boundaries. Record answers in [the decision log](11-decisions-and-open-questions.md).

Exit: no unresolved choice that would force reworking the first CRUD/authentication slice.

## Phase 1 — Small PHP foundation

Create the app structure, one connection file, shared layout/functions, error logging, sessions, a cookie preference, and basic authentication/role guards. Use real registration under the agreed policy. Reuse approved colors and spacing without recreating every UI screen immediately.

Exit: local PHP connects to the selected database; protected pages and both roles behave correctly; an error is handled/logged; the student can explain the files.

## Phase 2 — Two complete CRUD modules

Implement categories and products with HTML forms, PHP validation, search/filter, JOIN display, unique SKU handling and confirmation-based deletion of permitted records. Establish the history-safe restriction for referenced records.

Exit: all four CRUD operations on two tables are demonstrable; invalid inputs and direct unauthorized requests are tested. Document the five reusable functions and database relationships.

## Phase 3 — Minimal reliable cash sale

Add product selection, basket quantities, exact totals, cash tender/change, basic shift association, saved sale/item/payment data, stock movements and receipt history. Make checkout atomic and retry-safe before adding optional features.

Exit: the ₱99/₱100 example works persistently, duplicate submission has one effect, and forced failure rolls back the entire sale.

## Phase 4 — Everyday workflows

Add durable hold/resume, manually recorded online payment, receipt download/print, own/all transaction views, simple stock adjustments, low-stock information, basic Admin dashboard and shift closing.

Exit: core daily flows work together after refresh/reopen and with internet disconnected; local services remain running.

## Phase 5 — Agreed extended features

Implement the confirmed Admin return workflow and remaining agreed discount/settings/account-management behavior. Add split payment, cash-in/out or full-sale void handling only according to the recorded scope decision. Use original sale snapshots for reversals and refunds.

Exit: returnable quantity, refund amount, stock effect and access checks are tested; shift reconciliation remains correct.

## Phase 6 — Submission readiness

Complete final-app tests, fix material failures, export and clean-import SQL, write the reproducible setup instructions, capture final screenshots, complete the manuscript and rehearse code explanations/live demo.

Exit: school-complete, POS-complete and demo-ready gates in [the test guide](08-testing-and-acceptance.md) pass with evidence.

## Keep progress reviewable

Build one feature slice at a time. Update the matching requirement, tests and notes after behavior changes. Separate “implemented” from “tested.” Keep a short change log and preserve a known working state. Do not replace the staged plan with a single large unexplained code dump.

Use [Saturday progress notes](templates/progress-check.md) to record what works, what remains and which files the student can demonstrate that week.
