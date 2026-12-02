# S04 — Remaining values to enable RM issuance

**Status:** Pending Product Owner / authorized JMC confirmation. No values or approval are inferred here. This request is limited to the configuration gates used by registration confirmation.

Please provide:

1. **Official No. RM rule:** exact format or formatter rule using the approved PostgreSQL sequence, numbering scope (global or scoped), permitted character set and maximum length (the approved column allows up to 30 characters), sequence start/restart behavior, and whether gaps caused by rolled-back transactions are acceptable. Include synthetic examples only. If gapless numbering or a different scope is required, identify that so the allocator design can be revised.
2. **Required identity fields:** exact required field keys for each registration form, or explicitly confirm that no identity fields are mandatory:
   - FORM-001: `patient_name`, `preferred_name`, `birth_place_date`, `sex`, `religion`, `nationality`, `education`, `address`.
   - FORM-002: `patient_name`, `birth_place_date`, `sex`, `religion`, `education`, `occupation`, `address`, `phone`, `marital_status`.

The intake currently treats all extracted fields as optional because the recovered source does not mark them required. Sensitive identity numbers are excluded. The source checksums are verified, while canonical form approval remains unverified. Providing these values enables only the RM confirmation gate; it does not approve clinical form use, deployment, or UAT acceptance.

| Field | Response |
|---|---|
| Approved No. RM format / formatter | Pending |
| Numbering scope | Pending |
| Start/restart and gaps policy | Pending |
| Mandatory identity keys by form | Pending |
| Decision authority / confirmation reference | Pending |
