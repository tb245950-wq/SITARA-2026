# SITARA Subdomain Service Inventory

Tanggal audit: 2026-10-22; snapshot utama sekitar 08:43–08:50 UTC (04:43–04:50 America/New_York). **AUDIT ONLY.** Tidak ada build, deploy, restart/reload, perubahan DNS/firewall/Compose/source, instalasi paket, migrasi, atau akses record pasien.

## Arti status bukti

- **VERIFIED:** diamati langsung melalui konfigurasi/metadata atau request yang disebut; hanya berlaku pada cakupan dan waktu tersebut.
- **PARTIALLY VERIFIED:** sebagian bukti tersedia, tetapi end-to-end, durasi, atau authority belum terbukti.
- **NOT VERIFIED:** belum diuji atau bukti tidak tersedia; bukan berarti pasti gagal.
- **NOT CONFIGURED:** komponen tidak ditemukan pada konfigurasi yang diperiksa; scope dinyatakan.
- **BLOCKED:** verifikasi/perubahan memerlukan akses atau otorisasi yang belum tersedia; tidak diterobos.

## Hasil lima mapping

| Hostname | Service URL lokal | Local root | HTTPS publik | HTTP publik / redirect | Service aktual | Evidence status |
| --- | --- | --- | --- | --- | --- | --- |
| dev.sitaradev.my.id | http://127.0.0.1:18081 | 200 | 200 | 200; tidakredirect | Vue/Vite development + Laravel dev via dev-nginx | VERIFIED |
| staging.sitaradev.my.id | http://127.0.0.1:18082 | 200 | Timeout awal; recheckIPv4 200 | 200; tidakredirect | Stack DB/Redis terpisah tetapi image Vite/demo local yang sama | VERIFIED untuk recheck; availability historis PARTIALLY VERIFIED |
| api.sitaradev.my.id | http://127.0.0.1:18083 | 200 JSON metadata | 200 JSON metadata | 200; tidakredirect | API-only alias development; root bukan API klinis | VERIFIED |
| docs.sitaradev.my.id | http://127.0.0.1:18084 | 200 | 200 | 200; tidakredirect | Panduan statis curated lingkungan/API, bukan portal seluruh repo | VERIFIED |
| status.sitaradev.my.id | http://127.0.0.1:18085 | 200 | 200 | 200; tidakredirect | Halaman polling health dev/staging; bukan monitoring historis lengkap | VERIFIED |

Service URL adalah upstream untuk connector pada host/network-host, bukan URL client/browser. Connector pada bridge container tidak dapat memakai127.0.0.1 untuk menjangkau host tanpa rancangan network tambahan. Port18081–18085 masing-masing dipublish gateway ke8081–8085, hanya loopback; origin lama18080 tetap ada. Tidak ada port collision teramati. Ini hasil audit existing, bukan konfigurasi baru.

## DNS dan TLS — seluruh hostname

System resolver mendapat A104.21.9.76/172.67.159.77 dan AAAA2606:4700:3033::6815:94c /2606:4700:3037::ac43:9f4d (**VERIFIED**). Respons server:cloudflare. Detail proxied CNAME/tunnel route dan account policies **NOT VERIFIED/BLOCKED** tanpa control-plane. Handoff routes.json berstatus PENDING adalah dokumen lama; jangan diperlakukan sebagai bukti hostname belum bekerja.

CA/hostname verification berhasil pada seluruh hostname; wildcard*.sitaradev.my.id dan apex, TLS1.3, Let's Encrypt YE2, valid2026-10-02T20:37:34Z sampai2026-12-31T20:37:33Z (**VERIFIED**). Staging initialhandshake timeout lalu certificate recheckIPv4 sukses. DedicatedIPv6 reachability, auto-renewal, alerting expiry, dan external observer **NOT VERIFIED**. Tidak ditemukan error1033 pada sampel respons audit; ini tidak membantah outage pada waktu lain.

## Routing, dependency dan authentication

| Host/path | Hasil lokal/publik | Makna dan batas |
| --- | --- | --- |
| dev /api/health | 200, statusok, postgres/redisok | Readiness dependency foundation; tidak membuktikan fitur klinis |
| staging /api/health | 200, statusok, postgres/redisok | Staging backend milik stack terpisah |
| api /api/health | 200, statusok, postgres/redisok | Route config membuktikan upstream dev, bukan staging |
| dev/staging/api /api/auth/user HEAD tanpa cookie | 401 lokal dan publik | Endpoint identitas mensyaratkan auth; tidak membuktikan login/session/clinicalRBAC |
| api /sanctum/csrf-cookie HEAD | 404 lokal | API-only gateway tidak memproxy bootstrap CSRF SPA; tidak melakukan GET yang membuat cookie |
| status /health | 200 lokal/publik | Statis: gateway saja |
| status /checks/dev dan /checks/staging | 200 lokal/publik, dependencyok | Live proxy health; menampilkan nama dependency secara publik |
| docs/status root tanpa cookie | 200 lokal/publik | Tidak ada challenge auth dari vantage audit; gateway tidak mengatur auth |

Semua rootGET adalah metadata/static/appshell; tidak ada clinical record yang diambil. Login app berada pada Vue route, root200 bukan bypass login. Namun Vite client tersedia sebelum login dan edge membership control tidak teramati. Clinical access matrix belum diimplementasikan menurut TASK001; 401 identity bukan bukti field-level access control.

## Header aman yang diamati

| Response | Header teramati | Belum ditemukan pada sampel |
| --- | --- | --- |
| dev/staging root | content-type:text/html,cache-control:no-cache,nosniff | HSTS,CSP,X-Frame-Options,redirectHTTP |
| api root | application/json,cache-control:no-store | nosniff,HSTS,CSP,redirectHTTP |
| docs root | text/html,nosniff | HSTS,CSP,X-Frame-Options,redirectHTTP |
| status root | text/html,cache-control:no-store,nosniff | HSTS,CSP,X-Frame-Options,redirectHTTP |
| health API | application/json,no-store/private,nosniff | Auth gate dan sanitization contract untuk detail publik belum disahkan |

Tidak menyalin Set-Cookie, token, server logs atau identifier koneksi. Respons edge/body HTML dapat berbeda dari lokal karena edge transformations; kesesuaian dinilai dari route config, response type/title dan service behavior, bukan mengklaim hash seluruh HTML sama. Source config dibandingkan dengan mount metadata; isi config memory Nginx tidak didump/di-reload. Exact Cloudflare Published Route upstream tetap belum diverifikasi lewat dashboard.
