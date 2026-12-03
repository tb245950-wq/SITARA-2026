# DEV-06 — Regresi dan kandidat rilis staging

**2 Desember 2026 · LULUS.** Kandidat lokal `dev06-20261202T142416Z` berisi tiga image dengan konfigurasi build staging. Stack sementara `sitara-dev06-candidate` menjalankan digest yang tercatat di manifest dengan database terpisah dan Nginx pada `127.0.0.1:18089`. Staging aktif masih memakai image sebelumnya. [Manifest kandidat dan checksum migration](../testing/evidence/dev06-release-manifest.json)

## Regresi

| Pemeriksaan | Hasil |
|---|---|
| Laravel pada PostgreSQL disposable UAT | 151 lulus dan 4.049 assertion. 50 skip karena tes memerlukan identitas atau baseline database tersendiri. |
| Foundation dan integritas PostgreSQL | 4 tes, 24 assertion, lulus pada disposable foundation. |
| Autentikasi dan dukungan staf | 19 tes, 117 assertion, lulus pada disposable auth. |
| Registry template | 5 tes, 27 assertion, lulus pada disposable registry. |
| Pasien dan rekam medis | 7 tes, 91 assertion, lulus pada disposable pasien/RM. |
| Registrasi | 15 tes, 201 assertion, lulus pada disposable registrasi. |
| Frontend | 48 tes Vitest lulus. TypeScript dan build Vite berhasil. |
| Composer dan Pint | Manifest Composer valid. Pint lulus pada 187 file. |
| Browser UAT | 23 dari 23 skenario Playwright lulus dalam 2.3m. |

Kelima run khusus mencakup seluruh 50 skip pada suite agregat. Run auth awal gagal karena baseline uji hanya memuat migration auth pertama. Run ulang menyertakan kolom audit `entity_id` dari manifest. Run registrasi awal mendapat HTTP 429. Run terisolasi yang secara eksplisit memakai cache dan sesi array lulus, sementara alur browser DEV-03 dan DEV-04 memakai Redis melalui HTTP.

Run browser pertama lulus 22 dari 23 skenario. Tes paket memilih baris berdasarkan pasien dan status kehadiran, sehingga beberapa janji untuk pasien yang sama memenuhi locator. Setelah locator memakai ID janji dari API, tes paket dan suite browser lengkap sama-sama lulus.

## Kandidat staging

- Build memakai source lokal di atas HEAD `e0c39cd7017c9fceebe4bc51e84527de9918f60b`. Karena working tree masih berisi perubahan, manifest mencatat hash source dari 395 file build dan konfigurasi terkait.
- Ketiga digest image lokal sudah dicocokkan dengan container kandidat yang sedang berjalan dan sehat. `composer check-platform-reqs` serta `nginx -t` lulus.
- Di database kandidat, 15 migration sesuai manifest DEV-01 berhasil. Percobaan kedua melaporkan `Nothing to migrate`. `/login` melayani bundle frontend statis. API health melaporkan PostgreSQL dan Redis sehat, API pasien tanpa sesi mengembalikan HTTP 401, dan rute provisional tidak terdaftar pada kandidat.
- Sebelum promosi, STG-01 perlu mencocokkan konfigurasi proxy tepercaya dengan ingress staging yang aktif. Saat dicek, Compose mematok `172.21.0.10`, sedangkan konektor staging teramati di `172.21.0.7`. STG-02 perlu mengaktifkan `SESSION_BLOCK=true` pada staging agar menggunakan konfigurasi sesi Redis yang diuji di dev. STG-03 memverifikasi HTTPS, cookie dan CSRF melalui hostname staging.

Pengujian UAT klinis dilakukan pada lab sintetis. Aktivasi klinis, data pasien nyata, dan akses production berada di luar kandidat staging ini. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
