# SITARA provisional FT-02/FT-03 data model

**State:** PROVISIONAL ENGINEERING CONTRACT — isolated PostgreSQL only, not a JMC-approved production schema. Migration is gated by `APP_ENV=testing|local`, `SITARA_PROVISIONAL_DOMAIN_SCHEMA=true`, and a database name ending in `_provisional`. Never run it against shared staging or production.

```mermaid
erDiagram
    USERS ||--o| PRACTITIONER_PROFILES : authenticates
    PATIENTS ||--o{ PATIENT_SERVICE_ENROLLMENTS : enrolls
    PATIENTS ||--o{ PATIENT_PRACTITIONER_ASSIGNMENTS : assigned
    PRACTITIONER_PROFILES ||--o{ PATIENT_PRACTITIONER_ASSIGNMENTS : serves
    SERVICE_CATALOG ||--o{ PATIENT_SERVICE_ENROLLMENTS : defines
    SERVICE_CATALOG ||--o{ PATIENT_PRACTITIONER_ASSIGNMENTS : scopes
    PATIENTS ||--o{ APPOINTMENTS : schedules
    PRACTITIONER_PROFILES ||--o{ APPOINTMENTS : conducts
    PATIENT_PRACTITIONER_ASSIGNMENTS ||--o{ APPOINTMENTS : authorizes
    PATIENT_PRACTITIONER_ASSIGNMENTS ||--o{ PATIENT_ASSIGNMENT_EVENTS : history
    PATIENT_SERVICE_ENROLLMENTS ||--o{ PATIENT_SERVICE_ENROLLMENT_EVENTS : history
    APPOINTMENTS ||--o{ APPOINTMENT_EVENTS : lifecycle
    APPOINTMENTS ||--o| APPOINTMENT_ATTENDANCE : records
    APPOINTMENTS ||--o{ APPOINTMENT_ATTENDANCE_EVENTS : corrects
    PATIENTS ||--o{ PATIENT_CONSENTS : has
    PATIENTS ||--o{ CLINICAL_DOCUMENTS : owns
    TEMPLATE_VERSIONS ||--o{ CLINICAL_DOCUMENTS : templates
    PATIENT_CONSENTS ||--o{ CLINICAL_DOCUMENTS : prerequisites
    CLINICAL_DOCUMENTS ||--o{ CLINICAL_DOCUMENT_VERSIONS : versions
    CLINICAL_DOCUMENTS ||--o{ CLINICAL_DOCUMENT_AUDIT_EVENTS : audits
```

## Constraints and gaps

- Practitioner login, professional profile, and verification are separate. Operational assignment requires `verification_status=verified` and `operational_enabled=true`.
- Patient service enrollment and practitioner assignment carry effective dates and immutable lifecycle event tables. A partial unique index prevents two active enrollment rows for the same patient/service. Assignment overlaps need application-level policy and remain a JMC decision.
- Appointment records reference a patient, service, practitioner, assignment and creator. A PostgreSQL transaction advisory lock serializes booking attempts by practitioner and overlap is checked against duration plus buffer. Duration/buffer bounds are configuration-driven; availability windows and capacity settings are present but empty/disabled by default. Operating hours/capacity are not invented; JMC must configure and approve them before use.
- Attendance is one current record per appointment; status corrections require a reason and append to `appointment_attendance_events`.
- Administrative session history is a strict metadata allowlist by design; the payload column is for nonclinical administrative metadata only. Clinical audit/version/attendance/history rows have PostgreSQL append-only triggers in this provisional schema.
- Clinical drafts link patient, appointment (optional pending policy), practitioner, approved template version and current consent evidence. FORM-015 is excluded. No signing/amendment API exists. Content is JSONB in the isolated provisional database and must not contain real patient data.
- Data retention, guardian consent authority, approved status vocabularies, clinical field access, record correction, audit readers, scheduling hours/capacity, and exact document/session linkage remain pending JMC decisions.
