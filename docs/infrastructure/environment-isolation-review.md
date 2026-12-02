# SITARA Environment Isolation Review

Tanggal audit: 2026-10-22; snapshot utama sekitar 08:43–08:50 UTC (04:43–04:50 America/New_York). **AUDIT ONLY.** Tidak ada build, deploy, restart/reload, perubahan DNS/firewall/Compose/source, instalasi paket, migrasi, atau akses record pasien.

**Environment Isolation: PARTIAL.** Tidak ditemukan dev/staging memakai instance DB atau Redis yang sama pada metadata yang diperiksa; belum ada bukti isolasi menyeluruh/production readiness. Tidak ada query data/roles DB atau inspeksi patient records.

| Area | Development | Staging | Status dan risiko |
| --- | --- | --- | --- |
| Compose/runtime config | sitara-independent; .env | sitara-staging; .local/staging.env | VERIFIED: file terpisah,mode0600,Git-ignored; keduanya config_cached=false |
| Laravel mode/debug | APP_ENV=local,APP_DEBUG=false | APP_ENV=local,APP_DEBUG=false | VERIFIED: debug off baik; staging tetap demo/local, bukan production-like |
| PostgreSQL instance/network | own postgres,dev network | own postgres,staging network | VERIFIED: dua container; DB sama-sama bernama sitara_dev tetapi bukan instance yang sama |
| DB credentials | Dev runtime credential | Staging runtime credential | VERIFIED: username dan password berbeda melalui equality comparison saja, tanpa nilai/hash dicetak |
| PG persistence | sitara-independent_postgres_data | sitara-staging_postgres_data | VERIFIED: named volume berbeda,tidak publishPGhost |
| DB role privilege | Bootstrap role disebut superuser oleh runbook | POSTGRES_USER runtime pada Compose | PARTIALLY VERIFIED: konfigurasi/history; atribut role server aktual NOT VERIFIED,tidak query |
| Redis instance/data | Own redis+dev redis_data | Own redis+staging redis_data | VERIFIED: container/network/volume terpisah;6379 tidak publishhost |
| Redis DB/prefix | DB0/cacheDB1; prefix default dari config | DB0/cacheDB1; sitara_staging_ dan sitara_staging_cache_ | VERIFIED konfigurasi; nomor DB sama aman lintas instance, bukan bukti sharestate; keys tidak dibaca |
| Redis authentication | No REDIS_PASSWORD runtime available | No REDIS_PASSWORD runtime available | PARTIALLY VERIFIED: Compose tidak menetapkan ACL/auth; bukan internet-exposed SITARA Redis; flat network/gateway risk tetap ada |
| Session | Redis; SESSION_DOMAIN/COOKIE/SECURE unset => config defaults | Redis; host-only domain kosong,sitara_staging_session,Secure=true | VERIFIED konfigurasi; runtime cookie attributes/auth exchange NOT VERIFIED. Dev URL/HTTPS inference perlu diperbaiki |
| Cache | Dev Redis,default cache prefix | Staging Redis,prefix eksplisit | VERIFIED: namespace/store fisik terpisah; tidak membaca cache |
| Queue | Dev Redis/default queue | Staging Redis/default queue | VERIFIED konfigurasi store terpisah; worker/scheduler NOT CONFIGURED pada Compose SITARA; execution NOT VERIFIED |
| APP_KEY | Dev key | Key berbeda | VERIFIED equality comparison; tidak mencetak key/hash; rotasi/ownership NOT VERIFIED |
| Secret scope | .env backend; PG environment selektif | Seluruh staging.env diberi juga ke postgres | VERIFIED: APP_KEY ikut terlihat pada metadata postgres; distribusi secret terlalu luas |
| Application storage | /app/storage dalam writable layer,tidak ada mount | Sama tetapi layer/container berbeda | VERIFIED pemisahan fisik, tetapi persistence NOT CONFIGURED: recreate dapat kehilangan file klinis/uploads/runtimefiles |
| Logging | LOG_CHANNEL=stderr; Docker json-file | LOG_CHANNEL=stderr; Docker json-file | VERIFIED stream/container terpisah; explicit rotation NOT CONFIGURED, sanitization/centralretention NOT VERIFIED |
| Images | Dev backend/frontend/nginx | Menggunakan latest artifact dev yang sama | VERIFIED: artifact reuse bukan shared data, tetapi mutabletag/production-like build belum aman |
| Networks | dev bridge,Internal=false | staging bridge,Internal=false | VERIFIED terpisah; gateway berada di keduanya dan dapat menjangkau data plane; bukan security boundary kuat |
| Backups/recovery | Runbook framework/disposable historis | Tidak ada fresh restore evidence untuk staging | PARTIALLY VERIFIED: filearchive ada; scheduled/off-host/encryption/RPO/RTO NOT VERIFIED |

## API, CORS dan cookie boundaries

Frontend helper memakai relative /api dan /sanctum/csrf-cookie,fetch credentials=same-origin. Dev frontend mencapai Laravel dev melalui dev-nginx; staging frontend mencapai Laravel staging melalui staging-nginx. Jadi keduanya **tidak** memakai satu shared API pada arsitektur frontend sekarang (**VERIFIED source+proxy config**; login browser tidak dijalankan).

api.sitaradev.my.id terhubung ke Laravel dev pada /api/* saja. Root JSON menyatakan development, bukan separate API deployment. Staging tidak mengonsumsi hostnameapi. Route /sanctum/csrf-cookie tidak diteruskan pada api-only origin dan HEAD404 teramati. CORS supports_credentials=true tetapi allowed origins eksplisit: dev allowlist berisi local/dev/apex,staging berisi staging/loopback18082. Sanctum stateful domains terpisah dan api hostname tidak tercantum. Tidak ada wildcard CORS/domain parent yang ditemukan pada konfigurasi yang diperiksa.

Ini konsisten untuk same-origin SPA. Mengganti frontend ke api hostname tanpa desain ulang akan merusak alur CSRF/session dan berisiko memakai data dev dari staging. Jangan memberi SESSION_DOMAIN=.sitaradev.my.id atau broad CORS hanya agar login lintas host bekerja. Host-only cookie tetap membutuhkan kontrol terhadap sibling subdomain dan CSRF; same-site tidak sama dengan same-origin. Routing browser guard bukan pengganti authorization server-side.

APP_URL dev masihhttp://localhost:18080; staginghttps publik. Tidak ada trusted proxy contract eksplisit pada bootstrap; API gateway meneruskanHost tetapi tidak menetapkan full sanitized forwarded scheme/client-IP contract. Securecookie dev unset adalah risiko konfigurasi; audit tidak membuat session/login atau membaca nilai cookie untuk membuktikan perilaku aktual.

## Apa yang sudah baik dan yang menghalangi PASS

Isolasi DB/Redis/volume/key/credential adalah fondasi yang nyata; nama database yang sama tidak menyebabkan collision antarserver. PASS menyeluruh belum dapat diberikan karena shared flat-network gateway, storage ephemeral, distribusi secret staging kePG, demo/runtime artifact yang sama, queueexecution kosong, recovery dan negative session-isolation tests belum diverifikasi. Tidak ada bukti pasien nyata di kedua environment yang diklaim; audit sengaja tidak memeriksa data.

Setelah otorisasi terpisah, acceptance perlu membuktikan sesi dev tidak diterima staging, session/cache/job tidak saling terbaca, object storage/backup tidak silang, servicegateway tidak menjangkau DB plane, serta recreate/restore tidak kehilangan data. Gunakan data sintetis dan kredensial uji; tidak dijalankan TASK004.
