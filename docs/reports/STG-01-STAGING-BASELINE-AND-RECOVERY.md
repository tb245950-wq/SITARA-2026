# STG-01 — Baseline staging dan uji pemulihan

**2 Desember 2026 · LULUS untuk persiapan database dan pemulihan.** Kandidat DEV-06 belum dipromosikan. Pemeriksaan ingress menemukan konfigurasi yang perlu diselaraskan sebelum promosi.

## Target staging

| Pemeriksaan | Hasil |
|---|---|
| Docker Compose project | `sitara-staging` |
| PostgreSQL | 17.11, database dan role `sitara_staging`, system identifier `7714694488926433301` |
| Volume PostgreSQL | `sitara-staging_postgres_data`, terpisah dari volume development dan production |
| Baseline migration | Schema `public` berisi nol tabel dan tabel `public.migrations` belum ada |
| Akses staging | `stagging.sitaradev.my.id/login` merespons HTTP 200. API health melaporkan PostgreSQL dan Redis sehat. Login sebagai pengguna belum diuji di tahap ini. |

## Backup dan pemulihan

- Backup PostgreSQL custom terverifikasi di `.backups/staging/stg01-sitara-staging-20261202143452Z.dump`. Ukurannya 871 byte, sesuai baseline database yang kosong, dengan izin file `0600`. Direktori backup diabaikan Git.
- SHA-256 arsip `60105d5b65f261587c3f15b56595ceae5c20f2c3b434e81e964fa6ae38a097cc`.
- `pg_restore --list` membaca arsip. Restore satu transaksi ke database baru `sitara_stg01_restore_20261202_143452` di cluster kandidat terpisah dengan system identifier `7714712514150625301` berhasil. Dump schema hasil restore cocok dengan sumber setelah normalisasi metadata pg_dump dan perbedaan ownership cluster. Database hasil restore menunjukkan nol tabel public dan tabel migration belum ada.
- Percobaan awal berhenti pada validasi nama database disposable sebelum restore. Format nama diperbaiki dan hanya arsip yang berhasil direstore di atas yang dipakai sebagai bukti. Database staging tetap pada baseline semula.
- Bila perlu pemulihan setelah promosi, verifikasi checksum dan restore ke database baru. Cocokkan hasil restore dengan baseline sebelum mengalihkan koneksi aplikasi. Pertahankan volume asal dan image yang sedang aktif sebagai basis pemulihan.

## Pemeriksaan sebelum promosi

1. Cocokkan ulang target database, riwayat migration, serta digest kandidat. Terapkan 15 migration dari manifest setelah baseline cocok. [Manifest kandidat DEV-06](../testing/evidence/dev06-release-manifest.json)
2. Selaraskan trusted proxy saat menyiapkan promosi. Rute Cloudflare yang teramati menuju `http://nginx:8080`. Konektor ada di `172.21.0.7`, sedangkan backend staging dikonfigurasi memakai `172.21.0.10`. Alamat `172.21.0.10` tampak kosong saat diperiksa. Verifikasi kembali alamat dan topologi sebelum menerapkan perubahan, terutama karena konektor juga melayani hostname lain.
3. Verifikasi kebijakan Cloudflare Access di dashboard. Permintaan anonim dari pemeriksaan ini mendapat HTTP 200 dari halaman login aplikasi, sehingga hasil ini hanya membuktikan keterjangkauan hostname.
4. Aktifkan penguncian sesi Redis sesuai kandidat dan uji ulang HTTPS, cookie, CSRF, login, serta alur pendaftaran sintetis pada STG-03. Command provisioning staging lama mematok nama database `sitara_dev`. Gunakan jalur provisioning yang secara eksplisit memverifikasi `sitara_staging` sebelum membuat akun uji.

STG-01 membaca database staging dan menguji restore di cluster terisolasi. STG-02 menangani promosi image serta migration staging. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
