# Phase 3 — Authentication, Authorization Infrastructure & Security Foundation

Tanggal 2026-10-20. Otorisasi pengguna: APPROVED WITH CONDITIONS, workspace `/home/sec0/SITARA-BACKUP`. **Status akhir: PASS untuk scope foundation Phase 3. Seluruh 37 FR tetap NOT VERIFIED. Phase 4 belum dimulai.**

## Baseline dan scope

Sebelum perubahan: Git bersih, main pada 5812da2 setelah implementasi Phase 2 06e0ac1; tanpa remote. Lima service Compose sehat; hanya Nginx publish HTTP loopback 18080. Instruksi backend/AGENTS.md dibaca; PHP/Composer/tests dijalankan dalam container. Tidak ada akses GitLab internal, data pasien, deployment publik, canonical clinical roles, atau tabel pasien/appointments/TKA/psychology.

Backend memakai Laravel Sanctum 4.3.3 untuk first-party session authentication. Auth routes berada pada Laravel web stack agar session/CSRF berlaku juga ketika Origin/Referer tidak ada. Endpoint current user/logout/audit memakai auth:sanctum. Password diverifikasi melalui Laravel Hash/session guard, sesi diregenerasi setelah login, logout menginvalidasi sesi Redis dan merotasi CSRF. Tidak ada registrasi publik, remember-me, personal access token, atau credential default.

Laravel 13 mendukung bypass token melalui metadata same-origin secara native; middleware RequireCsrfToken memperketat jalur ini untuk tetap mewajibkan token. Test menjalankan CSRF sesungguhnya dan HTTP runtime juga membuktikan 419 tanpa token. Tidak ada pengecualian CSRF untuk auth. Health tetap stateless; pengecualian middleware stateful pada health tidak mengecualikan endpoint authentication.

Login membatasi lima attempt per IP per 60 detik, termasuk attempt sukses/input invalid, dengan hashed key pada Redis. Attempt keenam 429 dan Retry-After. Unknown user dan password salah mempunyai respons generik identik, tidak mengungkap detail validasi/SQL. API tanpa Accept tetap JSON 401. Rate limiting juga diuji melalui HTTP dengan X-Forwarded-For berubah pada tiap request, sehingga spoofed proxy headers tidak menjadi bypass.

Authorization memakai Laravel Gates, permission technical eksplisit dan default `[]`; security.audit.read satu-satunya permission operasional. Unknown ability menolak. Uji 401/403 dan permission positif PASS; client tidak dapat menambahkan permission melalui login. Ini bukan canonical role/permission matrix SITARA.

Vue 3/TypeScript memakai Pinia dan Vue Router: halaman login, session restoration sebelum guarded navigation, redirect internal, logout, loading/error states, label input, autocomplete, keyboard focus dan CSS responsif. Store menyimpan metadata user dalam memori. Tidak ada localStorage/session token; sandi input dibersihkan setelah submit. Restoration outage menutup protected navigation dan dapat dicoba ulang. Logout gagal tetap menampilkan error dan dapat dicoba ulang.

## Audit, migration dan topologi

[IND-013](../adr/IND-013-spa-security.md) mereview dampak schema dan pilihan keamanan sebelum migration. Migration additive hanya membuat users dan security_audit_events; SHA256 pada auth-migrations.json. Tabel framework Phase 2 tetap utuh. Rehearsal pada PostgreSQL baru membuktikan idempotency, rollback hanya auth tables, remigration, dan test synthetic. Guard upgrade development mewajibkan checksum serta evidence rehearsal sesuai, schema/history baseline Phase 2, lalu membuat backup mode0600 sebelum migration additive. Tidak ada rollback/reset/drop database development. [Upgrade evidence](../testing/evidence/phase-3-migrate-dev.txt) dan [audit akhir](../testing/evidence/phase-3-audit-final.txt).

Database development akhir hanya failed_jobs, migrations, users, security_audit_events; users=0, failed_jobs=0, migration entries=2. [Counts](../testing/evidence/phase-3-development-counts.json). Akun dummy/sandi acak hanya dibuat pada disposable database. Tidak ada credential dicetak atau masuk Git. Backup private di .backups diabaikan Git/Docker context; disposable DB dan stopped HTTP containers dipertahankan tanpa cleanup otomatis.

Audit mencatat login_success, login_failed (termasuk invalid/throttle), logout, access_denied (API 401/403), hanya event, technical actor ID nullable dan timestamp. Tidak ada attempted email, password, token, cookie, IP, payload atau query string dalam audit. Akses API audit memerlukan Gate eksplisit dan default deny. Audit storage failure membatalkan login serta menghapus sesi parsial; diuji. Retensi **draft 90 hari**, command security:prune-audit explicit/manual, tanpa scheduler; penghapusan hanya event kedaluwarsa diuji pada disposable.

Topologi actual: browser → HTTP loopback Nginx → FastCGI PHP, Redis internal. Cookie host-only, session HttpOnly, SameSite=Lax, Secure=false sesuai HTTP development, lifetime 120 menit. CORS exact origins dengan credentials, CSRF endpoint dirutekan ke PHP. Tidak ada trusted HTTP proxies; spoofed forwarded headers diabaikan. HTTPS/staging membutuhkan Secure=true dan review terpisah. [Operasi keamanan](../security/authentication.md) memuat endpoint, prosedur dan konsekuensi.

## Hasil acceptance

| Acceptance | Status | Evidence |
|---|---|---|
| Backend authentication | PASS | Auth feature tests, actual HTTP login/current-user/logout |
| Sanctum SPA authentication | PASS | CSRF bootstrap, session cookie, auth:sanctum; bearer tokens tidak diterima |
| Session dan CSRF | PASS | Session rotation, token rotation, 419, replay pre-login/post-logout 401 dengan Redis |
| Login rate limit | PASS | Feature test dan HTTP attempt keenam 429; spoofed forwarded IP tidak melewati bucket |
| Authorization default deny | PASS | Guest 401, authenticated tanpa permission 403, unknown ability deny, explicit permission 200 |
| Frontend login/logout/guards | PASS automated foundation | 7 auth store/guard tests, 3 health regression tests, TypeScript/Vite build |
| Security audit | PASS | Login sukses/gagal/logout/denied, restricted listing, draft retention dan fail-closed test |
| Semua automated tests/regression | PASS | [Verification](../testing/evidence/phase-3-verification.md), [auth/HTTP rehearsal](../testing/evidence/phase-3-rehearse.txt), [Phase 2 rehearsal](../testing/evidence/phase-3-phase-2-rehearse.txt) |
| Secrets/credentials tidak masuk Git | PASS | [Isolation/secret scan](../testing/evidence/phase-3-isolation.txt), .env ignored, no remote |
| Dokumentasi/evidence/commit lokal | PASS | Laporan ini, ADR, runbook dan commit implementasi/penutup pada local git log |

Final tests: 14 backend regression tests (62 assertions), 11 auth tests (61 assertions), 1 PostgreSQL/Redis integration test, 3 Phase 2 database integrity tests, 10 frontend tests: **39 automated tests PASS**, ditambah actual HTTP assertions dan seluruh 11 verification checks exit0. Tidak ada skipped test pada seleksi final. [Source match](../testing/evidence/phase-3-source-match.txt): 41 backend files, 12 frontend files dan konfigurasi Nginx cocok dengan runtime image.

Dependency audit Composer dan npm juga tidak menemukan advisory/vulnerability yang dikenal pada waktu pemeriksaan; evidence phase-3-composer-audit.json dan phase-3-npm-audit.json.

Masalah yang ditemukan dan diperbaiki: ownership dependency/formatting pada bind mount, constructor syntax TypeScript erasableSyntaxOnly, isolasi rate-limit dan Sanctum guard cache antar feature test, startup HTTP rehearsal (diganti direct PHP server dengan retry), middleware stateful health, dan named-route redirect error pada API tanpa Accept. Percobaan rehearsal awal tersimpan terpisah, termasuk kegagalan; hasil final ada pada phase-3-rehearse.txt. Tidak mengklaim percobaan gagal sebagai PASS.

## Batas verifikasi dan keputusan tersisa

Interactive browser E2E/manual UAT, audit assistive technology, canonical identity/onboarding/recovery dan clinical role matrix **NOT VERIFIED**. Styling dan semantics aksesibilitas dasar tersedia; bukan klaim sertifikasi aksesibilitas. Production/TLS/public deployment, DB runtime/migrator least privilege (bootstrap local masih superuser), audit retention final serta off-host backup tetap keputusan sebelum staging. Tidak ada token issuance, role administration atau fitur domain yang diimplementasikan.

Tidak ada blocker dalam scope foundation yang tersisa. **0 dari 37 FR dipromosikan; seluruhnya NOT VERIFIED.** Commit hanya lokal, tanpa push/remote. Commit implementasi: `0bd7da5` (feat: implement Phase 3 Sanctum SPA auth and security foundation). Commit penutup memuat normalisasi ANSI/whitespace pada evidence serta metadata penutupan; hash tersedia melalui git log. Normalisasi tidak mengubah hasil test.

Pekerjaan berhenti pada Phase 3. **Persetujuan pengguna terpisah diperlukan sebelum Phase 4.**
