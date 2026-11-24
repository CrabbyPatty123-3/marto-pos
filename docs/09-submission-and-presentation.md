# Submission and presentation guide

Source: instructor PDF sections 6–10. This is a completion checklist; it does not imply the deliverables already exist.

## Required package

| Deliverable | Required content | Current state |
| --- | --- | --- |
| Project proposal | Title, problem, target users/roles, features/modules and initial table list | Template prepared |
| Working application | Complete source folder and integrated behavior | First PHP/MySQL app implemented; see docs 13–14 |
| SQL export | Database structure and sample data | Clean sample SQL exported and import tested |
| Final README | Project/team names, fresh XAMPP setup/import instructions, test Admin login, feature list | README includes setup, demo logins and feature list; team details still needed |
| Proposal and final manuscript | Objectives, system/users, ERD/table descriptions, screenshots, implementation mapping, test cases/results, challenges/lessons | Templates prepared |
| Live presentation | Working demonstration and code explanations | Demonstration sequence proposed below |

Use the [proposal template](templates/proposal.md), [manuscript template](templates/manuscript.md), [test log](templates/test-log.md) and [Saturday progress template](templates/progress-check.md).

## Proposed 10–15 minute demonstration

1. Explain the store problem, users and school-project scope.
2. Show the final ERD and explain one-to-many relationships and a JOIN.
3. Demonstrate registration according to the agreed policy, login and both roles.
4. As Admin, demonstrate complete product/category CRUD, search/filter and delete confirmation using disposable records.
5. Show invalid input, duplicate SKU handling and a blocked Cashier direct Admin request.
6. As Cashier, open a shift, complete a cash sale, view/download its receipt, and demonstrate hold/resume and manual online recording.
7. If implemented in the agreed scope, show Admin return handling and shift close reconciliation.
8. Walk through one prepared statement, one validation function, password verification and an authorization guard.
9. Explain a checkout rollback/duplicate prevention test and one lesson learned.

Practice within the time limit. Optional features must not crowd out the required CRUD, security and code explanation evidence.

## Before submitting

- [ ] Title, student/team names, section and instructor are accurate.
- [ ] Every R01–R23 item maps to delivered code and evidence.
- [ ] The exported SQL imports into the documented environment.
- [ ] Test Admin/Cashier accounts work; passwords in the database are hashes.
- [ ] README contains only safe demonstration credentials, not real database administrator secrets.
- [ ] At least 15 tests have actual results and dates.
- [ ] Final screenshots show the final PHP app, not the UI prototype presented as final functionality.
- [ ] No local credentials, session files, runtime logs or personal data are included.
- [ ] Generated temporary files and `work/` are excluded.
- [ ] Prototype/reference material is clearly separated from final application code.
- [ ] UI assets needed offline are included legally and work without internet.
- [ ] Each team member can explain the source and contribute to a live modification.
- [ ] A backup exists and the submitted archive was opened and checked.
- [ ] Actual due date and submission instructions have been confirmed in class.

## Documentation integrity

AI assistance is allowed under the guide's explainability condition. Learn the implementation as it is built. Keep a record of contributions, decisions, problems and fixes. Do not claim a test passed without execution or describe a proposed table as an implemented database.
