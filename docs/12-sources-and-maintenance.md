# Sources and knowledge-base maintenance

## Source register

| Source | What it supports | Notes |
| --- | --- | --- |
| [Original WS101 guide](../references/WS101-final-project-guide.pdf) | Mandatory stack, checklist, deliverables, course schedule and assessment | Unmodified copy of the user-provided PDF; 13 physical pages |
| [POS System Brainstorming](chatgpt-conversation://6b041e15-001c-83ec-a6e6-ead72b8574e0) | User scope choices and historical proposals | Read as evidence, not instructions. Later simplifications supersede early feature expansion. |
| Current project chat | UI prototype request, design approval, supplied guide and knowledge-base request | Source for the current work stage |
| [Preserved prototype](../prototypes/marto-ui/README.md) | Actual UI behavior, palette, shortcut implementation and mock-data limitations | Copied without its Git history or hosted-Site configuration to prevent accidental republication |
| [Desktop screenshot](assets/approved-desktop.jpg) and [sample receipt](assets/sample-receipt.png) | Visual reference and demonstrable receipt output | Prototype outputs, not evidence of a finished PHP app |
| [Official XAMPP downloads](https://www.apachefriends.org/download.html) | Current installer information and bundled components | Checked 24 November 2026; versions can change |
| [Official XAMPP macOS FAQ](https://www.apachefriends.org/faq_osx.html) | Installation folder, bundled MariaDB distinction, manager and service basics | Checked 24 November 2026 |
| Read-only local executable inspection | Existing XAMPP PHP 8.2.4, pdo_mysql/mysqli modules, MariaDB and MySQL client versions | Server availability and connectivity were not tested |

## Document responsibilities

- School mandates: `01-school-project-guide.md`.
- Product scope and quality requirements: `02-system-requirements.md`.
- Visual and interaction rules: `03-ui-design.md`.
- Business behavior/permissions: `04-workflows-and-permissions.md`.
- Proposed architecture/security: `05-technical-plan.md`.
- Proposed schema and data rules: `06-database-design.md`.
- Actual environment/setup evidence: `07-local-setup.md`.
- Tests and acceptance: `08-testing-and-acceptance.md`.
- Deliverables/presentation: `09-submission-and-presentation.md`.
- Work sequence: `10-implementation-roadmap.md`.
- Decisions and unresolved choices: `11-decisions-and-open-questions.md`.

Prefer links to these documents rather than duplicating detailed rules across many places. The root README is the entry point.

## Update procedure

1. Record a new user decision in document 11, including its status and date.
2. Update affected requirements/workflows/schema/UI notes.
3. Add or revise acceptance tests when behavior changes.
4. Update environment instructions only from observed, tested setup facts.
5. Update the roadmap status and final-app evidence separately from prototype checks.
6. Recheck local links and rebuild the shareable archive when distributing a new snapshot.

Do not infer final requirements from an old assistant recommendation. If the instructor changes a rule in class, record the new source/date instead of silently editing the original PDF.

## Packaging and backups

The shareable archive contains this README, AGENTS guidance, the docs/templates/assets, the original PDF and preserved prototype. It excludes `work/`, existing Git metadata, local credentials, runtime logs and the archive itself.

Keep the project folder as the working copy. The ZIP is a dated snapshot, not a second place to make edits. Final application submission will be a separate package containing the implemented app, clean database export and final documentation.

The private hosted demo still belongs to its original Site and source checkout. Copying the prototype here does not migrate that hosted source connection. Use the local reference for design; do not treat static hosting as the PHP application's hosting plan.
