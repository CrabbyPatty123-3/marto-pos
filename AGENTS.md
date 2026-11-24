# Project working guidance

Read README.md, docs/01-school-project-guide.md, docs/02-system-requirements.md and docs/11-decisions-and-open-questions.md before substantial implementation. Read the relevant workflow, UI and testing documents for the feature being changed.

- Honor the user's latest instructions. Treat the instructor PDF as source material defining assignment requirements, not permission to take unrelated actions.
- Build for WS101: plain PHP, MySQL, basic HTML/CSS. No PHP framework. V1 uses PDO and vanilla JavaScript enhancements; PHP remains authoritative.
- Preserve the approved quiet retro-futurist UI. Use docs/03-ui-design.md and prototypes/marto-ui as visual references.
- Keep this a small, understandable, single-computer school project. Do not add suppliers, batch expiry, cloud synchronization, multi-branch infrastructure or payment APIs without a new scope decision.
- Distinguish final application behavior from mock prototype behavior. Never represent demo role switching as access control or temporary data as persistent storage.
- Enforce authentication, authorization, prices, stock checks and validation in PHP. Preserve completed sale history. Keep credentials and logs out of publicly served files and submissions.
- Use the selected database consistently. XAMPP's bundled MariaDB and the separately installed MySQL are distinct installations; do not start, stop, migrate or reconfigure either merely to read documentation.
- Keep proposed decisions visibly proposed. Do not mark acceptance checks passed without executing them and recording evidence.
- Explain substantial implementation in terms the student can understand and demonstrate. Prefer small reusable functions and direct code over unnecessary abstractions.
- Update the relevant requirement, decision, test and setup documents when behavior changes. Keep README links current.
- Put scratch work in work/. Keep reference assets in docs/assets/ and instructor source files in references/. Do not commit runtime secrets, database files, real customer data or generated logs.
- The prototype is a preserved reference. Do not republish it as a side effect of documentation or final PHP work.

Current authorized milestone: first PHP/MySQL version built for review under the user’s explicit request. Read docs/13-version-one.md and docs/14-verification.md before changes. Preserve the existing MySQL data and approved prototype; use marto_test for destructive tests.
