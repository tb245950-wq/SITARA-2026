# Source snapshot: S04-FS-05 — Dokumentasikan architecture, logical ERD & data dictionary di GitLab Wiki

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/8333179f7dbf83adb21481b577986756?pvs=204
Last edited supplied by Notion: 2026-09-25T17:59:17.779Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/8333179f7dbf83adb21481b577986756 as of 2026-09-25T17:59:17.779Z:
<page url="https://app.notion.com/p/8333179f7dbf83adb21481b577986756">
<ancestor-path>
<parent-data-source url="collection://6763179f-7dbf-82a6-ae4b-8747c5e845df" name="Sprint Commitments / Work Items"/>
<ancestor-2-database url="https://app.notion.com/p/90e3179f7dbf82b2bc7901f7093c9946" title="Work Board"/>
<ancestor-3-page url="https://app.notion.com/p/ef13179f7dbf82fb8298015fe55147e1" title="02 — Delivery"/>
<ancestor-4-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"Acceptance Criteria":"GitLab Wiki memuat System Context & Architecture, Domain Model/Logical ERD, dan Data Dictionary. Setiap entity menunjukkan PK/FK, cardinality, ownership, sensitivity, state, constraint candidate, source actual/target/unknown, serta Validation ID untuk gap.","Blocked":"__NO__","Dependencies":"S04-FS-04 evidence dibaca; D-013; Product & User Flows F01–F14; source form/service mapping.","Evidence ID":"","Evidence Required":"URL GitLab Wiki; source file/diagram asli; commit link; daftar explicit unknown; laporan Notion berisi URL dan gap.","Flow IDs":"F01–F14","GitLab Internal Ref":"","GitLab Issue Required":"__NO__","GitLab Mapping":"N/A — Discovery","Owner":"Mugni — Full-stack","Priority":"P1","Requirement IDs":"R01–R14","Reviewer":"Juan — Lead","Risk / Fallback":"ERD adalah logical candidate, bukan izin data nyata atau automation policy. Bila mapping belum final, tandai candidate + Validation ID; jangan mengarang kolom/rule.","Sprint":["https://app.notion.com/p/0383179f7dbf83baac668116aa25b216"],"Status":"Ready","Type":"Technical","Update Mingguan":"Mulai dari source repository aktual dan peta flow canonical. Laporkan halaman Wiki, link dokumen asli, gap, dan review request.","Work Item":"S04-FS-05 — Dokumentasikan architecture, logical ERD & data dictionary di GitLab Wiki","date:Due:is_datetime":0,"date:Due:start":"2026-09-24","date:Terakhir Diperbarui:is_datetime":0,"date:Terakhir Diperbarui:start":"2026-09-22","url":"https://app.notion.com/p/8333179f7dbf83adb21481b577986756"}
</properties>
<iconMetadata>null</iconMetadata>
<content>
## Tujuan
Membuat high-level technical documentation yang dapat dipakai tim untuk melihat arsitektur, relasi data, dan ambiguity secara jelas.
## Proses
1. Baca source repository aktual dan kontrak state/flow; jangan menebak konfigurasi.
2. Buat halaman Wiki System Context & Architecture.
3. Buat Logical ERD dan Data Dictionary detail sesuai contract S04.
4. Tandai setiap candidate/unknown dan link ke Validation ID/Decision.
5. Laporkan URL Wiki + file diagram asli + commit/branch di Notion.
## Output
<mention-page url="https://app.notion.com/p/2a53179f7dbf82c2bb93016e6420cced"/>
## Batas
Tidak ada PII, credential, atau full reproduction instrumen eksternal. ERD belum berarti physical schema final sampai API/state/owner review selesai.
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
