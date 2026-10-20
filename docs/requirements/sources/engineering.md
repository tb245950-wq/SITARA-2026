# Source snapshot: 📐 📐 S04 — Engineering Documentation & GitLab Governance Contract

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/2a53179f7dbf82c2bb93016e6420cced?pvs=204
Last edited supplied by Notion: 2026-09-25T17:59:11.011Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/2a53179f7dbf82c2bb93016e6420cced as of 2026-09-25T17:59:11.011Z:
<page url="https://app.notion.com/p/2a53179f7dbf82c2bb93016e6420cced" icon="📐">
<ancestor-path>
<parent-page url="https://app.notion.com/p/0383179f7dbf83baac668116aa25b216" title="S04 — Identity, RM & Secure "/>
<ancestor-2-data-source url="collection://4393179f-7dbf-83af-ac6a-074289644e69" name="Sprints"/>
<ancestor-3-database url="https://app.notion.com/p/0d53179f7dbf82258a25815e22c4d6a4" title="Sprints"/>
<ancestor-4-page url="https://app.notion.com/p/ef13179f7dbf82fb8298015fe55147e1" title="02 — Delivery"/>
<ancestor-5-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"title":"📐 S04 — Engineering Documentation & GitLab Governance Contract"}
</properties>
<iconMetadata>{"type":"emoji","emoji":"📐"}</iconMetadata>
<content>
> **Tujuan:** menjadikan Wiki GitLab sebagai source of truth dokumentasi engineering, sementara Notion menyimpan scope/decision/validation. Dokumen ini adalah kontrak output S04 untuk Mugni dan review lintas role; bukan bukti bahwa arsitektur/CI sudah lulus.
<callout icon="🧭" color="yellow_bg">
	**Aturan utama:** tulis apa yang benar-benar ada di repository saat ini, tandai yang masih **candidate** atau **OPEN**, dan jangan menyamarkan asumsi sebagai konfigurasi aktual. Semua contoh memakai data synthetic/de-identified.
</callout>
## Output wajib di GitLab Wiki
<table header-row="true">
<tr>
<td>Halaman Wiki</td>
<td>Isi minimum yang harus eksplisit</td>
<td>Status yang boleh dipakai</td>
</tr>
<tr>
<td>Home / Documentation Map</td>
<td>Daftar seluruh Wiki, owner, tanggal update, source of truth, link dokumen asli, status Draft/Review/Accepted</td>
<td>Draft sampai direview</td>
</tr>
<tr>
<td>System Context & Architecture</td>
<td>Frontend, backend, database, storage, queue/cache, auth, audit, deployment boundary, trusted/untrusted boundary; diagram konteks dan container</td>
<td>As-is vs target dipisah</td>
</tr>
<tr>
<td>Domain Model, ERD & Data Dictionary</td>
<td>Entity, PK/FK, kardinalitas, lifecycle/status, soft-delete/audit, PII/clinical classification, ownership, index/constraint candidate, unresolved relation</td>
<td>Candidate physical ERD sampai review</td>
</tr>
<tr>
<td>API Contract v1</td>
<td>Endpoint, actor/RBAC, request/response schema, validation, status/error, pagination/filter, idempotency, audit event, side-effect prohibition, versioning</td>
<td>Draft contract sampai issue/MR</td>
</tr>
<tr>
<td>State & Authorization Matrix</td>
<td>Flow F01–F14, state, actor, allowed transition, forbidden transition, audit event, validation/decision dependency</td>
<td>Canonical state hanya bila Decision berlaku</td>
</tr>
<tr>
<td>ADR & Security Baseline</td>
<td>Runtime/database/storage/queue/test/framework aktual, secrets boundary, threat model, access decision, log/audit, backup/retention assumptions</td>
<td>Actual config atau explicit unknown</td>
</tr>
<tr>
<td>Development / CI / Runbook</td>
<td>Prerequisite, environment, commands verified, migration/seed, test/CI job, failure diagnosis, observability, rollback/recovery boundary</td>
<td>Verified hanya dengan direct evidence</td>
</tr>
<tr>
<td>Git Workflow & Commit Convention</td>
<td>Branch naming, protected branch setting aktual, Conventional Commits/convention, commit scope, issue link, MR template, reviewer, CI, merge rule, hotfix/revert, no-secrets rule</td>
<td>Convention proposal menuju accepted team rule</td>
</tr>
<tr>
<td>Testing Strategy & Synthetic Test Data</td>
<td>Unit/feature/contract/negative authorization/E2E boundaries, fixture data, evidence location, test command dan known gap</td>
<td>Test design bukan pass result</td>
</tr>
<tr>
<td>Open Questions & Assumptions</td>
<td>Validation ID, owner/channel, impact, safe fallback, link decision ketika resolved</td>
<td>Tidak boleh hilang dari dokumen</td>
</tr>
</table>
## Kedalaman minimum ERD
ERD wajib menampilkan kandidat relasi untuk users, roles, staff_profiles, patients, guardians, patient_guardians, rm_records, intake_submissions, service_catalog, service_enrollments, appointments, waiting_list_entries, attendance_records, payment_requests, payment_evidence, package_contracts, package_ledger_entries, clinical_document_templates, template_versions, clinical_documents, clinical_document_versions, document_signatures, external_documents, external_instruments, document_reviews, care_recommendations, closure_events, audit_events, serta import_batches/import_rows.
Untuk setiap tabel, tulis: tujuan, owner data, sensitivitas, primary key, foreign key, unique/check constraint candidate, state/value set, created/updated/deleted/audit fields, dan Validation ID bila field/rule belum final. Ini **logical data model candidate**, bukan izin untuk menyimpan seluruh instrumen eksternal atau PII nyata.
## Aturan Wiki, laporan Notion, dan GitLab
- Mugni membuat dokumen di **GitLab Wiki**, lalu pada laporan Work Item Notion mencantumkan link Wiki, link file sumber/asli bila ada, commit/MR/issue yang relevan, dan daftar gap.
- Tidak ada screenshot sebagai pengganti URL/commit/job log.
- Tidak ada raw patient data, credential, secret, atau full reproduction instrumen third-party.
- Setiap diagram menyebut versi/tanggal, source (as-is/current repo/target), dan **OPEN** yang tersisa.
- Semua perubahan schema/API setelah Wiki awal wajib memberi update ERD/data dictionary/API contract dalam MR yang sama atau linked MR.
## Gate GitLab Milestone & Issue
**HOLD sampai minimal ERD + API Contract + state/authorization matrix tersedia dan packet Admin JMC sudah diterima/dicatat.** Setelah itu:
1. Buat Milestone S04 dan isu per Work Item yang memang siap dibangun.
2. Issue memuat Flow ID, state, AC, negative behavior, test/evidence, dependency/OPEN, dan link Wiki.
3. MR menghubungkan issue, menjalankan CI, dan menyertakan reviewer.
4. Jangan membuat issue spekulatif untuk policy yang masih OPEN; gunakan spike/documentation issue atau fallback manual yang eksplisit.
## Definition of Done dokumentasi
- [ ] Semua halaman Wiki di atas ada, berindeks, dan memiliki owner/status.
- [ ] Architecture/ERD/API contract membedakan **actual**, **target**, dan **unknown**.
- [ ] ERD tidak menyamarkan policy/clinical authority sebagai kolom atau automation yang sudah final.
- [ ] Convention branch/commit/review/MR mencerminkan konfigurasi aktual atau menyebut gap-nya.
- [ ] Notion Work Item melaporkan URL Wiki + evidence asli + gap.
- [ ] QA dan UI/UX mereview bagian yang memengaruhi acceptance/flow, bukan hanya format dokumen.
</content>
</page>
