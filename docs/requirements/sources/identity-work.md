# Source snapshot: S04-FS-02 — Implement unified intake, patient/RM, preliminary & private documents

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/9f13179f7dbf82b2828f01f8fc1394a6?pvs=204
Last edited supplied by Notion: 2026-09-25T17:59:19.536Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/9f13179f7dbf82b2828f01f8fc1394a6 as of 2026-09-25T17:59:19.536Z:
<page url="https://app.notion.com/p/9f13179f7dbf82b2828f01f8fc1394a6">
<ancestor-path>
<parent-data-source url="collection://6763179f-7dbf-82a6-ae4b-8747c5e845df" name="Sprint Commitments / Work Items"/>
<ancestor-2-database url="https://app.notion.com/p/90e3179f7dbf82b2bc7901f7093c9946" title="Work Board"/>
<ancestor-3-page url="https://app.notion.com/p/ef13179f7dbf82fb8298015fe55147e1" title="02 — Delivery"/>
<ancestor-4-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"Acceptance Criteria":"Web/manual intake share state lifecycle; child/adult Template Family; required initial record after Admin marks registration fix (not a booking gate); Admin verification/dedupe, Patient/Guardian linking, RM pending/issued, and private External Clinical Document state work with synthetic data.","Blocked":"__YES__","Dependencies":"S04-FS-04; S04-FS-01; S04-UX-01; D-013; O-ADM-01/O-ADM-07.","Evidence ID":"EV-S04-FS-002","Evidence Required":"Expected GitLab schema/API/UI/test evidence for intake states, RM pending, no auto-merge/create, external upload/link/review, authorization/audit.","Flow IDs":"F01, F02, F13","GitLab Internal Ref":"Not created — Mugni to map under S04 milestone","GitLab Issue Required":"__YES__","GitLab Mapping":"Ready for decomposition","Owner":"Mugni — Full-stack","Priority":"P0","Requirement IDs":"R02–R04","Requirement Links":["https://app.notion.com/p/8e93179f7dbf82efa005817e7686df5f","https://app.notion.com/p/7233179f7dbf8387a20c81e6b8d168a0","https://app.notion.com/p/8e03179f7dbf828f94d18195fe06d48a","https://app.notion.com/p/2873179f7dbf8331977f81d80f385eda","https://app.notion.com/p/4ba3179f7dbf82b5b9f08175197fb9c9","https://app.notion.com/p/c533179f7dbf82dc934f01839fd783dc","https://app.notion.com/p/c283179f7dbf82b2abe481f0314d1e03"],"Reviewer":"Juan — Lead","Risk / Fallback":"No auto-RM/auto-merge; initial record is mandatory after fixed, but child form is not used for adults and special clinical forms are not assumed. Manual Admin intake and RM pending remain usable while O-ADM-01/O-ADM-07 and clinical mapping remain open.","Sprint":["https://app.notion.com/p/0383179f7dbf83baac668116aa25b216"],"Status":"Backlog","Type":"Technical","Update Mingguan":"","Work Item":"S04-FS-02 — Implement unified intake, patient/RM, preliminary & private documents","date:Due:is_datetime":0,"date:Due:start":"2026-09-27","date:Terakhir Diperbarui:is_datetime":0,"date:Terakhir Diperbarui:start":"2026-09-19","url":"https://app.notion.com/p/9f13179f7dbf82b2828f01f8fc1394a6"}
</properties>
<iconMetadata>null</iconMetadata>
<content>
## Tujuan
Implement unified intake, patient/RM, preliminary & private documents.
## Scope dan output
- Owner: **Mugni — Full-stack**
- Reviewer: **Juan — Lead**
- Requirement: **R02–R04**
- Dependency: S04-FS-01; S04-UX-01
## Acceptance
Web/manual intake share lifecycle; verification/dedupe, Patient/Guardian and RM pending/issued, required child/adult initial-record persistence after Admin marks registration fix, and authorized document access work with synthetic data. F02 does not block a scheduled service.
## GitLab instruction
Mugni membuat atau menautkan Issue di milestone sprint terkait. Issue memuat source requirement, in/out scope, acceptance checklist, dependency, risk, assignee, reviewer, test/evidence. Work item engineering/design/QA tidak selesai hanya karena file atau branch tersedia; MR/CI/QA evidence harus sesuai jenis perubahan.
## Risk / fallback
Manual Admin intake remains usable if public form release is blocked.
## Laporan anggota
Tuliskan pekerjaan aktual, keputusan teknis/desain/test, expected-vs-actual, blocker, evidence ID, GitLab internal reference, serta next action.
</content>
</page>

<parent-data-source-schema url="collection://6763179f-7dbf-82a6-ae4b-8747c5e845df">
The SQLite table definition for this page's parent data source. Use these column names and option values to set this page's properties, create sibling pages, or query the data source.
<sqlite-table>
CREATE TABLE IF NOT EXISTS "collection://6763179f-7dbf-82a6-ae4b-8747c5e845df" (
	url TEXT UNIQUE,
	createdTime TEXT, -- ISO-8601 datetime string, automatically set. This is the canonical time for when the page was created.
	"date:Due:start" TEXT, -- ISO-8601 date or datetime string. Use the expanded property (date:<column_name>:start) to set this value.
	"date:Due:end" TEXT, -- ISO-8601 date or datetime string, can be empty. Must be NULL if the date is a single date, and must be present if the date is a range. Use the expanded property (date:<column_name>:end) to set this value.
	"date:Due:is_datetime" INTEGER, -- 1 if the date is a datetime, 0 if it is a date, NULL defaults to 0. Use the expanded property (date:<column_name>:is_datetime) to set this value.
	"Evidence Required" TEXT,
	"Sprint" TEXT, -- JSON array of page URLs relating to {{collection://4393179f-7dbf-83af-ac6a-074289644e69}} data source, you must "view" {{collection://4393179f-7dbf-83af-ac6a-074289644e69}} to query this column
	"GitLab Internal Ref" TEXT,
	"Acceptance Criteria" TEXT,
	"Requirement Links" TEXT, -- JSON array of page URLs relating to {{collection://d9a3179f-7dbf-83b3-8a75-871a6b1df28d}} data source, you must "view" {{collection://d9a3179f-7dbf-83b3-8a75-871a6b1df28d}} to query this column
	"GitLab Issue Required" TEXT, -- "__YES__" = true, "__NO__" = false, NULL defaults to false
	"Status" TEXT, -- one of ["Backlog", "Ready", "In Progress", "Review", "Done"]
	"Evidence ID" TEXT,
	"Dependencies" TEXT,
	"Reviewer" TEXT, -- one of ["Juan — Lead", "Mugni — Full-stack", "Darrel — UI/UX", "Raihan — QA", "Stakeholder JMC"]
	"date:Terakhir Diperbarui:start" TEXT, -- ISO-8601 date or datetime string. Use the expanded property (date:<column_name>:start) to set this value.
	"date:Terakhir Diperbarui:end" TEXT, -- ISO-8601 date or datetime string, can be empty. Must be NULL if the date is a single date, and must be present if the date is a range. Use the expanded property (date:<column_name>:end) to set this value.
	"date:Terakhir Diperbarui:is_datetime" INTEGER, -- 1 if the date is a datetime, 0 if it is a date, NULL defaults to 0. Use the expanded property (date:<column_name>:is_datetime) to set this value.
	"Blocked" TEXT, -- "__YES__" = true, "__NO__" = false, NULL defaults to false
	"Flow IDs" TEXT,
	"Requirement IDs" TEXT,
	"Priority" TEXT, -- one of ["P0", "P1", "P2"]
	"Owner" TEXT, -- one of ["Juan — Lead", "Mugni — Full-stack", "Darrel — UI/UX", "Raihan — QA", "Team"]
	"Type" TEXT, -- one of ["Leadership", "Validation", "Technical", "UI/UX", "QA"]
	"GitLab Mapping" TEXT, -- one of ["N/A — Discovery", "Ready for decomposition", "Issue/Milestone created", "MR/CI evidence"]
	"Update Mingguan" TEXT,
	"Risk / Fallback" TEXT,
	"Work Item" TEXT
)
</sqlite-table>
</parent-data-source-schema>
