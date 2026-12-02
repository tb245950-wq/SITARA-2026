# JMC Requirements Traceability Mapping — TASK 002

2026-10-22. **Mapping draft, bukan perubahan requirement canonical atau evidence implementasi.**

## Source availability and provenance

Register lokal tersedia: [verification-register](../requirements/verification-register.md), [source index](../requirements/sources/README.md), dan snapshot `../requirements/sources/requirements-register.json`, dipulihkan 2026-10-20. Seluruh 37 ID asli dapat dipetakan dari snapshot; karena itu mapping keseluruhan bukan PENDING SOURCE ACCESS. Canonical live tidak dibaca ulang pada TASK 002; kesegaran/source approval terbaru tetap belum diverifikasi. Actual forms dan keputusan clinical authority yang belum tersedia ditandai pending, bukan dianggap ada.

Status canonical yang disalin tetap 18 Supported / Active, 14 Requires Refinement, 5 Blocked by Validation. Seluruh 37 acceptance implementasi lokal tetap **NOT VERIFIED**. Label DIRECT/SUPPORTING berarti relevansi pemodelan, bukan fitur/test PASS. Rule JMC-BR, decision JMC-DEC dan GAP di sini adalah ID lokal dokumentasi, bukan FR baru.

## Mapping seluruh register existing

| FR ID | Canonical domain/status (unchanged) | BPMN | Mapping/limitation | Coverage classification | Local acceptance |
| --- | --- | --- | --- | --- | --- |
| R01.1 | Security; Supported / Active | 01–06 | Cross-cutting staff session; bukan patient login | SUPPORTING | NOT VERIFIED |
| R01.2 | Security; Supported / Active | 01–06 | Policy/field/assignment belum disahkan; demo bukan RBAC | SUPPORTING; APPROVAL GAP | NOT VERIFIED |
| R01.3 | Security; Supported / Active | 01–06 | Audit activity/decision klinis perlu domain contract | SUPPORTING | NOT VERIFIED |
| R02.1 | Identity/RM; Supported / Active | 01/06 | Patient/Guardian/RM terpisah | DIRECT CONCEPT | NOT VERIFIED |
| R02.2 | Identity/RM; Requires Refinement | 01/02/06 | Satu RM lintas layanan; matching/issuance open | DIRECT CONCEPT | NOT VERIFIED |
| R02.3 | Identity/RM; Supported / Active | 01 | Manual identity verification; detail bukan lifecycle lengkap BPMN ini | SUPPORTING | NOT VERIFIED |
| R02.4 | Identity/RM; Requires Refinement | 01/02 | Mandatory initial record; snapshot bukan booking gate; urutan baru perlu rekonsiliasi | CONFLICT / DEC-02 | NOT VERIFIED |
| R03.1 | Identity/RM; Requires Refinement | 03/04 | Supporting external documents privat; bukan auto-routing | SUPPORTING | NOT VERIFIED |
| R04.1 | Intake; Supported / Active | 01 | Input pasien/wali lewat Admin; public web intake tidak ditambahkan oleh TASK 002 | PARTIAL COVERAGE | NOT VERIFIED |
| R04.2 | Intake; Supported / Active | 01/02 | Submission bukan final Patient/RM/enrollment/booking/payment | DIRECT GUARDRAIL | NOT VERIFIED |
| R04.3 | Intake; Requires Refinement | 01/03 | Variant/consent actual form belum final | OPEN SOURCE/APPROVAL DETAIL | NOT VERIFIED |
| R05.1 | Scheduling; Supported / Active | 05/06 | Appointment/state/conflict; tidak menetapkan destination ownership | SUPPORTING; OWNERSHIP GAP | NOT VERIFIED |
| R05.2 | Scheduling; Supported / Active | 05 | Capacity/conflict terkait; waiting-list FIFO tidak dimodelkan lengkap | RELATED / OUTSIDE DETAIL | NOT VERIFIED |
| R05.3 | Scheduling; Requires Refinement | 05/06 | Appointment changes bukan overwrite | DIRECT GUARDRAIL | NOT VERIFIED |
| R06.1 | TKA; Supported / Active | 02/06 | Multi-service enrollment/practitioner independen | DIRECT CONCEPT | NOT VERIFIED |
| R06.2 | TKA; Supported / Active | — | Package allocation di luar enam model; tidak diubah | OUT OF SCOPE | NOT VERIFIED |
| R06.3 | TKA; Supported / Active | 03 | Prasyarat attendance TKA; jangan digeneralisasi ke semua layanan | RELATED / SERVICE-SPECIFIC | NOT VERIFIED |
| R06.4 | TKA; Requires Refinement | — | Package mutation di luar scope; tanpa side effect baru | OUT OF SCOPE | NOT VERIFIED |
| R06.5 | TKA; Requires Refinement | — | Payment lifecycle di luar scope; tanpa booking/payment automation | OUT OF SCOPE | NOT VERIFIED |
| R07.1 | TKA; Requires Refinement | 03/06 | TKA first session assessment sesuai prasyarat layanan | PARTIAL SERVICE-SPECIFIC | NOT VERIFIED |
| R07.2 | TKA; Supported / Active | 03 | Actual JMC Daily Report; bukan SOAP generik; detail source pending | SUPPORTING; FORM DETAIL PENDING | NOT VERIFIED |
| R07.3 | Security; Supported / Active | 03/04/06 | Owner edit/sign dan metadata Admin terpisah | DIRECT GUARDRAIL | NOT VERIFIED |
| R08.1 | TKA; Requires Refinement | 03/04/06 | Recommendation/outcome per enrollment; tidak mendefinisikan Kepala Poli approval | SUPPORTING; REFERRAL GAP | NOT VERIFIED |
| R08.2 | TKA; Requires Refinement | 06 | Closure bukan otomatis dari referral/evaluation | DIRECT GUARDRAIL; AUTHORITY OPEN | NOT VERIFIED |
| R08.3 | TKA; Supported / Active | 03/06 | Shared template bertentangan D-013; tidak diputuskan TASK 002 | EXISTING SOURCE CONFLICT | NOT VERIFIED |
| R09.1 | Psychology; Requires Refinement | 03/04/06 | Psikologi Anak/recommendation; bukan universal TKA lifecycle | SUPPORTING | NOT VERIFIED |
| R10.1 | Psychology; Requires Refinement | 03/06 | Psikologi Dewasa; tidak menciptakan package counter | SUPPORTING | NOT VERIFIED |
| R11.1 | Psychology; Requires Refinement | 03/04 | External instrument documentation tanpa reproduce/score otomatis | SUPPORTING | NOT VERIFIED |
| R12.1 | Reminder; Supported / Active | — | Reminder pasien/wali H-1 berbeda dari notifikasi internal approval | NOT EXACT MATCH / GAP-02 | NOT VERIFIED |
| R12.2 | Reminder; Blocked by Validation | — | Production messaging pasien berbeda dari notification internal Admin | NOT EXACT MATCH / GAP-02 | NOT VERIFIED |
| R13.1 | Migration/Reporting; Blocked by Validation | — | Import/cutover aktif tidak dilakukan | OUT OF SCOPE | NOT VERIFIED |
| R13.2 | Migration/Reporting; Supported / Active | — | Tidak menyalin histori/clinical data | GUARDRAIL | NOT VERIFIED |
| R13.3 | Migration/Reporting; Blocked by Validation | 06 | Patient care timeline bukan persetujuan semua report/dashboard | SUPPORTING ONLY | NOT VERIFIED |
| R14.1 | Integration/UAT; Blocked by Validation | — | Tidak menambah integrasi sistem eksternal | OUT OF SCOPE | NOT VERIFIED |
| R15.1 | Integration/UAT; Requires Refinement | 01–06 | Reviewer/participant bukan otomatis signer | REVIEW GATE | NOT VERIFIED |
| R15.2 | Integration/UAT; Blocked by Validation | 01–06 | BPMN/XSD bukan go-live approval | RELEASE GATE | NOT VERIFIED |
| R15.3 | Security; Supported / Active | 01–06 | Dokumentasi sintetis tanpa secret/PII | DIRECT GUARDRAIL | NOT VERIFIED |

## Workflow-to-rule coverage

| BPMN | Business rules | Existing FR context | Explicit gaps |
| --- | --- | --- | --- |
| 01 | JMC-BR-001–006, 023/024/027/028 | R02.1–R02.4, R04.1–R04.3 | Field/consent/trigger dan final identity verification belum approved |
| 02 | JMC-BR-005/007/008/023/024 | R04.1/R04.2/R06.1; F03 | Clinical routing validator/SOP belum ada; manual Admin tetap |
| 03 | JMC-BR-004/009/010/011/023/024 | R07.1–R07.3, R09.1/R10.1/R11.1 | Actual form access/version/signing detail |
| 04 | JMC-BR-010–015, 023–027 | R08.1/R09.1 dan R01.2/R01.3 supporting | GAP-01/04/05; Kepala Poli approval bukan exact FR di snapshot |
| 05 | JMC-BR-014–019, 023–025 | R05.1–R05.3, R01.2/R01.3 | GAP-02/03/05; jangan gunakan reminder R12 sebagai exact notification FR |
| 06 | JMC-BR-020–024, 026/027 | R02.2/R06.1/R08.1/R08.2 | GAP-05/07; N services/cycle ditunjukkan, bukan closure otomatis |

## Traceability gaps — tidak menciptakan FR identifier

| Gap ID lokal | Requirement discussion baru / missing exact mapping | Supporting context, bukan exact coverage | Tindak lanjut |
| --- | --- | --- | --- |
| T002-GAP-01 | Kepala Poli approval asal/tujuan dan rejection tanpa active destination | R08.1/R09.1 recommendation; R01.2/R01.3 security | Approve DEC-01, lalu minta perubahan canonical melalui owner |
| T002-GAP-02 | Notifikasi internal Admin otomatis setelah approval | R12.1/R12.2 adalah reminder pasien/wali, bukan event ini | Review DEC-10; request requirement change resmi, tanpa menetapkan FR baru |
| T002-GAP-03 | Destination poli schedules, Admin coordinates | R05.1 appointment; snapshot F04 berpusat Admin | Rekonsiliasi RACI melalui DEC-16 |
| T002-GAP-04 | Withdraw/correction/reopen referral dan impact ke keputusan | R01.3/R07.3 hanya supporting | DEC-12; formal lifecycle requirement |
| T002-GAP-05 | Waktu aktivasi layanan tambahan, termasuk sebelum appointment pertama | R06.1 multi-service tidak menetapkan timing | DEC-09; explicit state/authority contract |
| T002-GAP-06 | Siapa memvalidasi initial manual routing dan detail clinical criteria | F03/O-ADM-08 routine manual responsibility; bukan SOP otomatis | DEC-14; jangan membuka ulang tanggung jawab manual yang sudah resolved |
| T002-GAP-07 | Patient care timeline lintas layanan sebagai fitur tersendiri | R02.2/R06.1 konsep shared identity; R13.3 report scope terbuka | Review audience/fields, tanpa mengklaim seluruh reporting sudah dipenuhi |

Tidak mengubah ID, canonical status, source snapshots, atau acceptance existing. Tidak ada Notion write, Git push, schema/app implementation atau clinical test baru.
