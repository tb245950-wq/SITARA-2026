# TASK 001 — Codebase Audit & Project Synchronization

Tanggal audit: 2026-10-22, America/New_York. **Status audit: COMPLETE untuk cakupan read-only yang dijelaskan. Implementation Readiness: NO-GO untuk workflow klinis baru.**

## 1. Ruang lingkup dan batas bukti

Audit mencakup source repository aktif, lockfiles, dokumentasi yang sudah ada, inventaris migrasi/test, versi binary dan metadata dependency pada container berjalan. Tidak ada source aplikasi, konfigurasi, dokumen lama, database, deployment, atau Git history yang diubah. Tidak dilakukan build Docker/Vite, instalasi dependency, migrasi, seeder, test aplikasi, login HTTP, query database, ekspor data pasien, push, reset, atau clean. Hanya tiga dokumen TASK 001 dibuat.

Keterangan bukti:
- **Inspeksi sekarang:** file/code/metadata dibaca langsung pada TASK 001.
- **Bukti historis:** artifact/laporan lama ditinjau; bukan test yang dijalankan ulang sekarang.
- **Belum diverifikasi:** schema database live, data aktual, UAT, dan keputusan formal JMC. Container berstatus healthy tidak membuktikan workflow klinis berfungsi atau schema live identik dengan migrasi.

## 2. Identitas repository dan Git

| Item | Hasil inspeksi |
| --- | --- |
| Repository aktif | `/home/sec0/SITARA-BACKUP` |
| Branch | `main` |
| HEAD | `920373326eba8014cfa9ae49b1dffbecca8d42dc` |
| Commit | `feat(auth): add local demo accounts, secure recovery and staff support chat` |
| Waktu commit | 2026-10-20T13:58:23-04:00 |
| Remote | Tidak ada output dari `git remote -v`; tidak ada remote yang dikonfigurasi |
| Working tree awal | DIRTY: 20 tracked files berubah dan 16 entri untracked; sebagian entri berupa direktori |
| Baseline integrity | 478 file tracked/untracked non-ignored dicatat checksum-nya sebelum penulisan dokumen |

Perubahan tracked yang sudah ada: konfigurasi demo dan test backend; helper akun dan test Python; frontend auth/router/session; App, header/sidebar/statistik, halaman login/bantuan/dashboard; CSS/main/workspaces; test auth dan Vite allowed hosts. Entri untracked meliputi command penggantian akun, Compose staging/subdomain, halaman/session component/CSS/test tambahan, gateway subdomain, laporan serta evidence lama. Perubahan ini bukan hasil TASK 001 dan tidak boleh dibuang atau dianggap sudah tersimpan di HEAD.

Struktur aktual: `backend/` Laravel, `frontend/` Vue, `infrastructure/docker/`, `infrastructure/database/`, `infrastructure/nginx/`, `infrastructure/subdomains/`, `docker-compose.yml`, `compose.staging.yaml`, `compose.subdomains.yaml`, dan dokumentasi `docs/`. Area secret/dependency/backup diabaikan Git; isinya tidak disalin ke laporan.

Checksum source pada container aktif cocok dengan repository untuk 21 file backend app/routes dan 26 file frontend src yang diperiksa. Ini hanya pemeriksaan cakupan file tersebut, bukan pembuktian provenance seluruh image atau clean release.

## 3. Teknologi yang benar-benar ditemukan

| Komponen | Manifest/lock | Runtime yang dibaca |
| --- | --- | --- |
| Laravel | Constraint `^13.17`, lock `v13.37.0` | Installed metadata `v13.37.0` |
| PHP | Constraint `^8.3`; Composer platform 8.4.0; image PHP 8.4 FPM | 8.4.26 |
| Sanctum | Constraint `^4.0`, lock `v4.3.3` | Installed metadata `v4.3.3` |
| Composer | Image composer:2 | 2.10.3 |
| Vue | Lock 3.5.44 | Installed 3.5.44 |
| TypeScript | Lock 6.0.3 | Installed 6.0.3 |
| Vue Router / Pinia | Lock 5.4.0 / 4.1.0 | Installed 5.4.0 / 4.1.0 |
| Vite / Vitest | Lock 8.3.4 / 5.0.5 | Installed 8.3.4 / 5.0.5 |
| vue-tsc | Lock 3.3.13 | Runtime executable tidak dijalankan |
| Node / npm | Engine Node `>=22.12.0 <23`; image Node 22 | Node 22.23.3 / npm 10.9.9 |
| PostgreSQL | Compose image 17-alpine | Server binary 17.11; tidak membuka koneksi DB |
| Redis | Compose image 7.4-alpine | Server binary 7.4.11; tidak membaca key/data |
| Nginx | Image unprivileged 1.28-alpine | 1.28.2 |
| Docker / Compose | Infrastruktur tersedia | Engine 29.9.2 / Compose 5.6.0 |
| PHPUnit / Pint | Lock 12.5.40 / v1.32.1 | Installed metadata sama; tidak dieksekusi |

Seluruh container SITARA dev/staging/gateway yang tercantum di `docker ps` sedang healthy pada inspeksi. Frontend Dockerfile menjalankan **Vite development server**, bukan static production build. Backend image mengandung dependency development. Staging tetap `APP_ENV=local` dan local demo aktif; ini lingkungan demonstrasi teknis, bukan production-ready staging.

## 4. Backend aktual

### Endpoint

Sumber: `backend/routes/api.php`, `backend/routes/web.php`, dan konfigurasi Sanctum.

| Metode/path | Implementasi / pembatasan |
| --- | --- |
| GET `/api/health` | HealthController; PostgreSQL SELECT 1 dan Redis PING; tidak dipanggil dalam audit ini |
| GET `/sanctum/csrf-cookie` | Endpoint paket Sanctum yang dipakai client; bukan route custom pasien |
| POST `/api/auth/login` | SessionController; validasi inline, CSRF, IP rate limit, session rotation dan audit |
| GET `/api/auth/user`, POST `/api/auth/logout` | `auth:sanctum`, sesi first-party |
| POST `/api/auth/forgot-password`, `/api/auth/reset-password` | RecoveryController; hanya gated local demo, broker/token Redis, email simulasi |
| GET `/api/support/status`, `/api/support/conversation`; POST `/api/support/messages` | Dukungan demo lokal, session-bound conversation dan rate limit |
| POST `/api/support/presence`, GET `/api/support/inbox`, POST `/api/support/inbox/{id}/reply` | Authenticated; pemeriksaan server-side identitas demo admin |
| GET `/api/security/audit` | `auth:sanctum` + Gate `security.audit.read`; maksimal 100 event teknis |

Tidak ditemukan endpoint registrasi pasien, Preliminary, katalog poli/layanan, enrollment, appointment, assessment, sesi terapi, referral, approval, clinical timeline, atau notifikasi bisnis.

### Struktur dan kontrol

- Satu model aplikasi: `App/Models/User.php`; password di-hash, permissions JSON disembunyikan. Tidak ada relasi domain pasien/guardian/staff.
- Controller: Health, Session, Recovery, Support, dan base Controller. Tidak ada controller domain klinis.
- Helper layanan berada di `app/Foundation` dan `app/Security`: HealthCheck/HealthReport, Audit, LocalDemo, StaffSupport. Tidak ada application services/domain services klinis.
- Tidak ditemukan file Form Requests, Policies, Jobs, Events, Listeners, Notifications, factories, atau seeders aplikasi. Validasi auth/help berada inline dalam controller.
- Sanctum dipakai untuk sesi web first-party; callback pengambilan bearer token mengembalikan null. Tidak ada implementasi penerbitan personal access token atau registrasi akun publik.
- `RequireCsrfToken` mematikan jalur origin-only bypass sehingga token CSRF tetap diperlukan. `VerifySessionPassword` membatalkan sesi ketika fingerprint password berubah.
- Gate teknis `security.audit.read` default deny; tidak ada clinical RBAC, hubungan staff-poli, assignment, delegasi, atau approval policy.
- `demo_workspace` adalah hint visual dari allowlist email lokal; bukan peran atau izin klinis. Tidak ada peran Kepala Poli atau Petugas Poli Tujuan.
- Audit menyimpan event/actor/time. Tidak ada patient/object ID, result, reason, versi assessment/referral, atau histori transisi klinis. Command prune 90 hari bersifat manual/draft dan tidak terjadwal; tidak boleh dipakai sebagai kebijakan retensi RM.
- Redis queue dikonfigurasi, tetapi tidak ada worker/scheduler Compose atau job notifikasi bisnis. `after_commit` pada konfigurasi Redis bernilai false; jaminan notifikasi setelah commit belum dirancang.
- Chat dukungan bukan notifikasi referral kepada Admin. UI bantuan saat ini adalah kartu kontak; backend chat dan heartbeat masih ada. Nomor WhatsApp kosong; pengiriman email reset sungguhan belum tersedia.

## 5. Temuan database — migrasi dan dokumentasi, bukan query live

Ada dua migrasi aplikasi, dikelompokkan dan diberi manifest checksum:
1. `backend/database/migrations/framework/2026_10_20_000001_create_failed_jobs_table.php` → `failed_jobs`.
2. `backend/database/migrations/auth/2026_10_20_000002_create_auth_foundation.php` → `users`, `security_audit_events`.

Tabel `migrations` dijelaskan oleh dokumen/schema historis sebagai metadata repository migrasi Laravel, bukan migrasi domain ketiga. `users` berisi id/email/password/permissions/timestamps; audit berisi id/event/actor_id/created_at. Tidak ada FK klinis; actor_id tidak memiliki FK. Tabel temporer integrity-test bukan schema pasien. Nama jobs/notifications dalam konfigurasi framework juga bukan bukti tabel tersebut dibuat.

| Konsep yang diminta | Keberadaan pada migrasi aplikasi |
| --- | --- |
| Patient / RM | Tidak ada |
| Guardian / responsible person / relationship | Tidak ada |
| Preliminary / intake / version / consent | Tidak ada |
| Services, departments/poli, staff/clinical roles | Tidak ada; `users` hanya akun teknis |
| Multi-service enrollment / practitioner assignment | Tidak ada |
| Appointments / availability / schedule revisions | Tidak ada |
| Assessments / therapy sessions / clinical notes | Tidak ada |
| Internal referrals / approval history | Tidak ada |
| Business notifications / delivery/outbox | Tidak ada |
| Patient care timeline / clinical audit | Tidak ada; audit keamanan teknis berbeda |

`docs/database/logical-erd-draft.md` dan `data-dictionary-draft.md` sudah memuat konsep Patient, Guardian, RM, Intake, dan calon relasi, tetapi jelas DRAFT/tidak approved. Gunakan sebagai bahan rekonsiliasi, bukan membuat dokumen/schema paralel atau menyalin kandidat tabel menjadi migrasi. Artifact schema historis berada di `docs/testing/evidence/phase-4-schema-readonly.json`; audit ini tidak memvalidasi ulang kondisi DB live atau ketiadaan data pasien.

## 6. Frontend aktual

Vue 3 + TypeScript + Pinia, shared same-origin API helper, router guard dan SessionBoundary. Login/logout, session restore/revalidation, state loading/error, forgot/reset password, bantuan kontak dan shell dashboard tersedia.

Tiga workspace visual: Admin, Psikolog, TKA/Terapis. Ada tiga URL dashboard dan 27 URL fitur dari konfigurasi navigation, tetapi URL fitur memakai satu shared empty-state view; Settings hanya menampilkan identitas akun. Tidak ada form registrasi pasien atau Preliminary. Statistik berupa tanda tidak tersedia, bukan query/count database; tidak ada analitik klinis aktual.

Route `/preview/:workspace` dan `/preview/:workspace/:feature` hanya didaftarkan saat `import.meta.env.DEV`; production bundle menghapusnya. Router memeriksa sesi dan validitas fitur untuk workspace, **tidak** memeriksa bahwa user memiliki hak atas workspace itu. Contoh: metadata demo Terapis tidak dengan sendirinya melarang URL Admin. Ini memang preview tanpa data; tidak boleh dijadikan otorisasi data klinis.

Kepala Poli/Petugas Poli Tujuan belum memiliki workspace, menu persetujuan, atau kebijakan API. Tidak ada akun/dashboard pasien; ini konsisten dengan konteks terbaru. `/support` yang publik adalah bantuan akun, bukan portal pasien.

## 7. Gap analysis

Status menilai kemampuan end-to-end. Halaman, kata di menu, dokumen draft, atau package yang terpasang tidak cukup untuk menyatakan fitur selesai.

| Module | Existing Implementation | Missing Capability | Risk | Recommendation | Status |
| --- | --- | --- | --- | --- | --- |
| Patient registration | Menu/empty page; desain identity/intake | Model/API/form/validasi/duplicate review/RM | Identitas ganda, data tidak valid | Finalisasi identity/field contract; implement satu vertical slice setelah gate | NOT IMPLEMENTED |
| Preliminary form | Dokumen draft dan sumber anak/dewasa | Form versi, completeness, provenance, consent, penyimpanan | Koleksi data sensitif/urutan proses salah | Setujui field dan trigger; rekonsiliasi dengan R02.4/F02 | BLOCKED — REQUIRES APPROVAL |
| Initial service routing | Tanggung jawab manual Admin tercatat | Route action, reason/evidence, review access | Sistem dianggap menentukan keputusan klinis | Manual terdokumentasi; jangan membuat kriteria/auto-routing | BLOCKED — REQUIRES APPROVAL |
| Service catalog | Label menu dan sumber layanan | Katalog persisten, poli, lifecycle dan terminologi final | Pedagogik/profesi/form salah dipetakan | Review katalog; tidak seed dari label UI | NOT IMPLEMENTED |
| Multi-service patient assignments | Konsep enrollment pada draft/sumber | Enrollment terpisah, assignment, constraints/API | Layanan lama tertimpa | Shared patient identity + banyak enrollment independen | NOT IMPLEMENTED |
| Clinical assessments | Link Assessment kosong | Instrumen, findings, version/sign/amend rules | Skor atau otoritas klinis diasumsikan | Setujui kontrak per layanan/instrumen | BLOCKED — REQUIRES APPROVAL |
| Internal referral requests | Diskusi stakeholder terbaru saja | Recommendation entity, evidence links, lifecycle/API/UI | Alasan/evidence hilang; referral duplikat | Desain referral teraudit berbasis enrollment asal/tujuan | NOT IMPLEMENTED |
| Kepala Poli approval | Tidak ada peran/policy/record | Otoritas asal/tujuan, delegation, decision/override | Persetujuan tidak sah | Putuskan authority; deny sampai approved | BLOCKED — REQUIRES APPROVAL |
| Automatic Admin notifications | Redis/failed_jobs dan chat support teknis | Domain event, durable notification, worker, retry/dedup | Notifikasi hilang atau dikirim sebelum commit | Desain after-commit/outbox/idempotency; bukan chat support | NOT IMPLEMENTED |
| Destination poli scheduling | Menu jadwal kosong | Queue approved-referral, staff scope, slot commit | Benturan tanggung jawab Admin vs poli tujuan | Setujui RACI; implement authorized scheduling | BLOCKED — REQUIRES APPROVAL |
| Schedule conflict handling | Expected cases di dokumen lama | Query/constraint/locking dan conflict-resolution UI | Double booking / jadwal lama tertimpa | Definisikan resource/interval; transaksi concurrency-safe | NOT IMPLEMENTED |
| Patient care timeline | Tidak ada domain record/event | Timeline lintas layanan dengan read policy | Riwayat tidak utuh atau bocor | Proyeksi shared patient + enrollment/events | NOT IMPLEMENTED |
| RBAC and data access | Session auth; Gate audit teknis | Lima aktor, poli, assignment, field/action matrix | Cross-role/cross-poli disclosure | Policy server-side dan negative tests setelah approval | PARTIAL |
| Clinical audit trail | Audit keamanan minimal | Patient/object/action/result/reason/version/retention | Tidak dapat menelusuri keputusan klinis | Perluas kontrak audit, bukan klaim audit lama sudah cukup | NOT IMPLEMENTED |
| Staff authentication foundation | Controller/guard/CSRF/session dan bukti test historis | Staff onboarding/role lifecycle/MFA sesuai keputusan | Demo disangka autentikasi production | Pertahankan fondasi; review hardening terpisah | IMPLEMENTED |
| Role dashboards as operational features | Shell responsif dan route empty state | Authorized live summaries, forms, workflow | 27 halaman disangka 27 fitur selesai | Hubungkan ke domain/API yang sama setelah policy | PARTIAL |

## 8. Cakupan test dan kegagalan yang diketahui

**Tidak ada test aplikasi dijalankan pada TASK 001; tidak ada fresh PASS yang diklaim.** Inspeksi menemukan 37 metode test backend dan 18 test frontend. Ini inventaris, bukan coverage percentage atau hasil eksekusi.

| Area | Isi source / artifact historis yang ditinjau | Batas klaim |
| --- | --- | --- |
| Backend auth/help | 11 AuthenticationTest + 8 LocalStaffHelpTest; artifact `docs/testing/evidence/local-staff-help/auth-tests.txt` mencatat 19 passed/117 assertions, exit 0 | Historis; memakai disposable DB dan menulis akun/audit/cache |
| Backend regression | Artifact `local-staff-help/backend-regression.txt` mencatat 14 passed/62 assertions | Historis; auth/database/integration dikecualikan |
| Database/integration | 3 integrity cases + 1 conditional infrastructure case | Tidak dieksekusi; integrity membuat temp tables/record; integration mengakses DB |
| Frontend | Auth 13, health 3, workspace routes 2 | Source ditinjau; laporan dashboard 21 Oktober mencatat 18 lulus, tidak diulang |
| Browser layout | `dashboard-layout-2026-10-21/results.json`: 18 kombinasi role/width + 3 hasil route; laporan menyebut 27 halaman | Bukti historis Chromium; bukan clinical UAT/RBAC proof |
| Dev/staging login | `subdomains-2026-10-21/login.json`: enam kombinasi akun/lingkungan | Historis; proxy HTTPS lokal dalam test bukan verifikasi DNS/public Access |
| Host tooling | `frontend-figma/verification.json` mencatat host Node 20.19.2 dan missing dependencies menyebabkan typecheck gagal; Docker dipakai kemudian | Temuan historis; host tooling tidak diuji ulang |

Kegagalan awal yang dicatat laporan lama: mock cookie pada test route belum lengkap, guard/CSRF/cache fixture auth, dan shell check memakai rg yang tidak tersedia. Laporan berikutnya menyebut perbaikan; tidak ada kegagalan runtime/test baru yang direproduksi pada TASK 001. Healthcheck existing bukan pengganti unit/integration tests. Tidak ada test referral/approval/multi-service/clinical scheduling karena fiturnya belum ada. Skrip verify/rehearsal/E2E tidak dijalankan karena dapat membuat database, migrasi, akun, audit, sesi, dan cache.

## 9. Risiko prioritas

| Prioritas | Temuan berbukti | Dampak dan tindak lanjut yang diusulkan |
| --- | --- | --- |
| P0 | Authority Kepala Poli asal/tujuan, clinical field/access dan lifecycle belum approved | NO-GO clinical workflow; lakukan keputusan tertulis sebelum schema/API |
| P1 | No clinical policies; UI workspace tidak membatasi user ke role | Jangan menghubungkan data pasien ke preview; bangun object/assignment/field authorization dulu |
| P1 | Dev/staging memakai local demo + Vite dev server; preview hilang pada production bundle | Perlu rancangan production UI/runtime dan release gate sebelum penggunaan nyata |
| P1 | Working tree dirty; running source di luar HEAD | Risiko reproduksi/rollback; inventaris dan review perubahan sebelum commit/release yang diotorisasi |
| P1 | Audit klinis, durable notifications, concurrency controls tidak ada | Keputusan tidak terlacak, notifikasi hilang, double booking; desain transaction/event contract |
| P1 | Admin diminta membaca riwayat medis tetapi minimum disclosure belum disetujui | Tetapkan field-level policy; jangan memberi akses seluruh RM berdasarkan label Admin |
| P2 | Runtime dev tidak menetapkan SESSION_SECURE_COOKIE secara eksplisit; proxy/TLS trust belum dirancang | Review cookie Secure/host-only/trusted proxy dan IP rate-limit; status final cookie tidak dites sekarang |
| P2 | Login limiter memakai request IP; reverse proxy tidak meneruskan kontrak trusted client IP | Bucket dapat terkumpul pada alamat proxy; jangan mempercayai header sembarang tanpa trusted-proxy design |
| P2 | APP_URL backend dev terdeteksi loopback; recovery hanya simulasi | Reset link publik belum operasional; review delivery/sender/URL tanpa menampilkan secret |
| P2 | DB bootstrap convention dan dev dependencies belum production least-privilege | Audit role DB, secret/key custody, backup/restore dan image production secara terpisah; privilege DB live tidak diperiksa |
| P2 | Draft retensi audit 90 hari dan histori klinis belum approved | Jangan menganggap command prune sebagai kebijakan RM atau compliance formal |
| P2 | Dokumen lama menyebut menu disabled/chat UI, sementara source kini halaman kosong/contact page | Sinkronkan dokumen setelah review, tanpa menimpa provenance/evidence lama |

Semua kekhawatiran di atas adalah temuan teknis/desain; audit ini tidak membuat pernyataan kepatuhan hukum atau mengekspos data pasien. Tidak ada kredensial atau nilai environment rahasia dimasukkan.

## 10. Keputusan JMC yang diperlukan

1. Kepala Poli yang berwenang menyetujui referral: asal, tujuan, atau kombinasi; kewenangan delegation/absence/override dan self-approval.
2. Preliminary: field minimal/anak-dewasa/guardian/consent, versi dan completion; kapan wajib lengkap terhadap routing/booking, dan apakah mengubah kontrak F02 lama.
3. Admin: field riwayat/assessment apa yang boleh dibaca untuk routing administratif; siapa memberikan keputusan klinis bila kriteria belum ada.
4. Katalog resmi dan hubungan poli/layanan/profesi, termasuk Pedagogik; jangan menormalisasi form evaluasi lintas layanan yang masih conflicted.
5. Matriks role × object × action × poli/assignment × field untuk Admin Pendaftaran, Psikolog, Terapis, Kepala Poli, Petugas Poli Tujuan; akun pasien tidak dibuat.
6. Bukti minimum referral, versi assessment yang dirujuk, status/revisi/withdraw/rejection dan kapan enrollment tambahan menjadi aktif.
7. RACI scheduling: Admin menerima notifikasi/review, poli tujuan menjadwalkan; siapa mengonfirmasi, mereschedule, dan menyelesaikan konflik.
8. Conflict rules: interval/durasi/buffer, timezone, patient/practitioner/resource scope, blocked slot vs warning, cancellation dan override.
9. Penerima/channel notification, read/ack/escalation, dedup/retry dan retensi; notifikasi tidak membawa detail klinis yang tidak perlu.
10. Retensi, koreksi/amendment, ekspor, consent/privacy owner, approver desain, UAT signer dan izin data nyata.

O-ADM-02 dan O-ADM-08 telah ditandai RESOLVED pada snapshot lama; jangan membuka ulang routine manual routing hanya karena SOP klinis otomatis belum ada. Yang perlu diputuskan adalah perubahan trigger/authority/access terbaru, bukan mengarang ulang keputusan lama.

## 11. Sinkronisasi dokumentasi yang perlu dilakukan nanti

Tidak mengubah dokumen lama. Dokumen baru ini menjadi delta audit, dengan daftar rekonsiliasi:
- `README.md`: status demo deployment/subdomains/current UI vs deskripsi historis; tegaskan clinical NO-GO.
- `docs/reports/development-roadmap.md`: tautkan workflow/referral baru dan approval gates, bukan menandai FR selesai.
- `docs/design/patient-identity-intake.md`, `docs/database/logical-erd-draft.md`, `docs/database/data-dictionary-draft.md`: perlu review bersama; jangan duplikasi Patient/Guardian/RM atau menetapkan schema sebelum approval.
- `docs/requirements/open-decisions.md`, `verification-register.md`, `traceability.md`: rekonsiliasi diskusi baru dengan 37 FR lokal; snapshot canonical tidak diubah diam-diam atau di-verify hanya dari percakapan.
- `docs/frontend/workspace-permission-matrix.md`, `screen-route-mapping.md`, `implementation-plan.md`: tambahkan dua aktor baru dan bedakan preview/empty pages dari fitur operasional. Screen mapping lama yang menyebut menu disabled kini historis.
- `docs/security/local-staff-help.md`: UI chat lama sudah diganti contact page; backend/heartbeat tetap ada; SMTP dan WhatsApp belum operasional.
- `docs/reports/workspaces-account-update-2026-10-21.md`, `subdomain-plan-2026-10-21.md`: baca addendum, bukan status awal saja; jangan mengubah evidence lama.

## 12. Arsitektur dan rekomendasi

Stack modular monolith Laravel + PostgreSQL + Redis + Vue dapat mendukung workflow baru setelah domain dan policy disepakati. Tidak perlu mengganti framework atau membuat user/patient identity terpisah per dashboard. Namun kemampuan teknis stack tidak berarti workflow sudah tersedia.

Usulan konseptual: satu Patient/RM, banyak Service Enrollment; clinician assignment dan appointment/clinical records terkait enrollment; referral mengacu ke enrollment asal dan layanan tujuan, assessment/evidence versi tertentu, decision history dan notification. Approval hanya membuka eligibility scheduling; rejection tidak membuat layanan tujuan aktif; aktivitas enrollment lama tetap utuh. State activation, naming/table/cardinality tetap memerlukan review ERD/dictionary yang sudah ada.

**Recommended Next Task:** TASK 002 — Workshop validasi workflow, otoritas referral, dan matriks akses JMC (documentation-only). Deliverable utama adalah decision log/RACI/field-access matrix yang disahkan. Ini memecahkan blocker fundamental sebelum schema/policy/API; belum merupakan izin mulai TASK 002.

Dokumen terkait baru: [workflow draft](../architecture/jmc-business-workflow-draft.md) dan [rencana fase](../plans/next-development-phases.md). Audit berhenti setelah dokumentasi dan laporan; semua build/deployment berikutnya tetap memerlukan persetujuan user.
