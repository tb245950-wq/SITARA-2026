# Clinical assignment revocation regression — 12 November 2026

The isolated UAT backend denies a practitioner from creating a new clinical draft against an appointment after their assignment has been revoked. The regression also confirms that the existing document and its versions remain unchanged.

- Command: `php artisan test --compact tests/Feature/ProvisionalClinicalOperationsTest.php`
- Result: 15 tests passed, 134 assertions.
- Relevant scenario: `test_clinical_api_creates_and_appends_draft_versions_with_practitioner_scope`
- Enforcement: revoke the active assignment through `PractitionerAssignmentService`, then attempt a new document through the provisional clinical API; expect HTTP 403 and unchanged document/version counts.
- Runtime: isolated exploratory UAT backend container.
