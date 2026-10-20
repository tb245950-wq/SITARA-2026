# SITARA foundation

Use container PHP/Composer and tests. Phase 2 explicitly authorizes reviewed framework migrations only after an empty development DB check; rollback/restore only on disposable databases. Do not add clinical models/migrations or install Boost/AI tooling. Upstream generated Boost setup was superseded by user instruction to avoid unnecessary dependencies. FR canonical is unverified. No internal GitLab, public deployment, or real patient data.

Phase 3 authorizes reviewed additive users/authentication and security audit migrations after disposable rehearsal. See IND-013 and infrastructure/database/phase3.py; never rollback/reset development. Permission strings are technical foundation only, no canonical clinical roles. Auth tests require a new sitara_p3 disposable database; exclude group auth from development regression. All 37 FR stay NOT VERIFIED. Stop before Phase 4 without user approval.
