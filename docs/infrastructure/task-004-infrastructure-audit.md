# TASK 004 — Infrastructure, Subdomain & Environment Audit

Tanggal audit: 2026-10-22; snapshot utama sekitar 08:43–08:50 UTC (04:43–04:50 America/New_York). **AUDIT ONLY.** Tidak ada build, deploy, restart/reload, perubahan DNS/firewall/Compose/source, instalasi paket, migrasi, atau akses record pasien.

**Status audit: COMPLETE untuk scope pemeriksaan ini. Infrastructure readiness: NO-GO untuk staging klinis/production; fondasi dev dan origin subdomain beroperasi.** Keterbatasan verifikasi tidak disamakan dengan kondisi layanan gagal.

Repository `/home/sec0/SITARA-BACKUP`, branch `main`, HEAD `920373326eba8014cfa9ae49b1dffbecca8d42dc`. Working tree sudah dirty sebelum audit: 20 tracked modified dan sejumlah untracked file/direktori. Baseline 498 file non-ignored dicatat checksum sebelum penulisan; perubahan lama dipertahankan.

## Arti status bukti

- **VERIFIED:** diamati langsung melalui konfigurasi/metadata atau request yang disebut; hanya berlaku pada cakupan dan waktu tersebut.
- **PARTIALLY VERIFIED:** sebagian bukti tersedia, tetapi end-to-end, durasi, atau authority belum terbukti.
- **NOT VERIFIED:** belum diuji atau bukti tidak tersedia; bukan berarti pasti gagal.
- **NOT CONFIGURED:** komponen tidak ditemukan pada konfigurasi yang diperiksa; scope dinyatakan.
- **BLOCKED:** verifikasi/perubahan memerlukan akses atau otorisasi yang belum tersedia; tidak diterobos.

## Metode dan batas pengujian

Inspeksi read-only file repository, metadata Docker inspect/network/stats, listener ss, OS/resources, firewall UFW/nftables/iptables, service/timer systemd dan kategori journal connector. DNS memakai system resolver; HTTP memakai curl tanpa cookie/credential, tidak mengikuti redirect, batas koneksi5detik/total12detik. GET terbatas pada root/health; HEAD pada protected identity dan API-only CSRF route untuk memeriksa routing tanpa login. Recheck memakai IPv4 setelah timeout staging. TLS memakai default CA validation dan hostname/SNI verification; tidak memakai insecure TLS bypass.

Health API yang sudah ada menjalankan SELECT1/PING sesuai kontrak foundation, tanpa query clinical record. Tidak ada koneksi DB langsung, dump, archive read, migrasi, seed, test aplikasi, vulnerability scan atau load test. Request audit dapat menghasilkan access log dan event access_denied otomatis oleh aplikasi; tidak mengklaim seluruh state host/database byte-for-byte tidak berubah. Tidak ada manual mutation data atau perubahan konfigurasi layanan. Jangan memasukkan secret/unit token, complete environment atau body pasien ke laporan.

Tidak ada Cloudflare management API atau akses dashboard; resolusi dari VPS bukan pemeriksaan dari lokasi independen. IPv6 ada di DNS tetapi jalur IPv6 tidak diuji terpisah. Snapshot bukan SLA/uptime24jam. Header/body normal yang diperiksa tidak membuktikan semua path aman; auth positif/login/CSRF/session lintas host tidak diuji.

## VPS overview — VERIFIED kecuali disebut lain

| Komponen | Hasil snapshot |
| --- | --- |
| OS / kernel | Debian GNU/Linux13.7 (trixie); Linux6.12.113+deb13-amd64 x86_64 |
| CPU | Intel Core i7-2670QM2.20GHz,4core/8logicalCPU; identitas provider/VPS tenancy NOT VERIFIED |
| RAM | 7856MiB total,3192MiB available,4664MiB used pada snapshot free |
| Swap | 5847MiB total,1416MiB terpakai; bukan bukti tekanan aktif tanpa time-series |
| Disk root/home | Satu /dev/sda1:104GiB,48GiB used,51GiB available,49% used |
| Load / uptime | Load0.74/0.83/0.89; uptime22jam14menit saat snapshot; bukan klaim24jam |
| Docker / Compose | Engine29.9.2; Compose v5.6.0 |
| Container | 26 running host-wide;11 SITARA, semuanya running/healthy saat diperiksa |
| Docker footprint | Images6.224GB; build cache5.759GB;13volumes481.1MB; tidak ada prune |

CPU/RAM/disk memiliki ruang untuk fondasi saat ini, tetapi capacity planning lima layanan terpisah dengan monitoring/full workload **PARTIALLY VERIFIED**. Satu host dipakai beberapa proyek; tidak dilakukan benchmark. Runtime stats SITARA menunjukkan frontend sekitar235–261MiB dan ~20%CPU pada satu sample; bukan sizing target tetap. Menambah full monitoring stack tanpa budget berisiko contention.

## Container dan networking

Dev: `sitara-independent-{backend,frontend,postgres,redis,nginx}-1`,5healthy, restart=no. Staging: `sitara-staging-{backend,frontend,postgres,redis,nginx}-1`,5healthy, unless-stopped. Gateway `sitara-subdomains-gateway-1`,healthy,unless-stopped. PostgreSQL17/Redis7.4 images dipin digest; frontend/backend/nginx staging memakai mutable tag `latest` dan artifact development yang sama. Tiga Compose aktual: docker-compose.yml, compose.staging.yaml, compose.subdomains.yaml. Tidak ditemukan worker/scheduler SITARA. Health gateway hanya /health statis, sehingga healthy gateway tidak membuktikan seluruh upstream sehat.

Origin 18080 dan18081–18085 hanya127.0.0.1; kelima port unik/tidak bentrok. SITARA PG5432/Redis6379 tidak dipublish host. Jaringan dev dan staging terpisah, tetapi masing-masing flat dan gateway menjadi anggota keduanya; Internal=false. Detail di [inventory](subdomain-service-inventory.md) dan [isolation](environment-isolation-review.md).

UFW active, defaultdeny incoming/routed; INPUT DROP dengan pengecualian UFW/Tailscale/aaPanel. DOCKER-USER tidak memiliki filtering rule. Docker DNAT/published ports proyek lain ada pada5433/6380/8889/9000 dan IPv6 listener. UFW defaultdeny tidak cukup membuktikan port Docker tertutup; model forwarding Docker harus direview. Lihat [Docker firewall guidance](https://docs.docker.com/engine/network/firewall-iptables/) dan [port binding](https://docs.docker.com/engine/network/port-publishing/). Tidak dilakukan koneksi ke DB/Redis/admin interface tersebut atau external portscan. Listener host lain termasuk SSH22,FTP21,HTTP80,MySQL3306 dan beberapa panel/dev ports; pemilik/kebutuhan/auth tiap port di luar scope belum diverifikasi.

## TLS, tunnel dan reverse proxy

Kelima hostname resolve ke Cloudflare A104.21.9.76/172.67.159.77 dan AAAA2606:4700:3033::6815:94c /2606:4700:3037::ac43:9f4d. Semua HTTPS root akhirnya200; staging mengalami satu initialtimeout lalu recheck sukses. Sertifikat yang diterima valid dan cocok wildcard*.sitaradev.my.id +sitaradev.my.id, issuer Let's Encrypt YE2, berlaku2026-10-02T20:37:34Z hingga2026-12-31T20:37:33Z; TLS1.3. Renewal/alerting expiry oleh pemilik edge NOT VERIFIED.

TLS berakhir pada edge Cloudflare yang teramati; gateway localhost menjalankan HTTP8081–8085, tanpa cert/listen TLS pada config yang diaudit. Connector membentuk transport tunnel; bukan originHTTPS certificate. Status root200 tidak membuktikan mode TLS account atau pemetaan control-plane persis. cloudflared-sitaradec dan cloudflared-debian active/running, Restart=on-failure,NRestarts=0 pada service activation sekarang. Journal SITARA tetap memperlihatkan reconnect; NRestarts=0 tidak meniadakan koneksi edge yang putus.

Gateway route dev->dev-nginx,staging->staging-nginx,api->dev-nginx hanya/api/*,docs/status->static curated directory. Tidak ada auth_directive di gateway. Forwarded client/scheme dan trusted proxy chain belum kontrak lengkap. HTTP semua host200, tidakredirect; HSTS/CSP/X-Frame-Options tidak terlihat pada respons yang diperiksa, nosniff ada pada dev/staging/docs/status dan API proxiedhealth tetapi tidak API root. Ketiadaan header tidak membuktikan exploit, namun perlu baseline hardening.

## Dokumentasi, monitoring dan recovery

Docs adalah panduan statis lingkungan/API; bukan portal lengkap BPMN/ERD/ADR/rules/traceability dan bukan raw export repo. Semua materi TASK001–003 masih file repository. Docs/status dapat dibuka tanpa cookie dari vantage audit. Jangan mempublikasikan paket internal sebelum membership policy dan curated build disetujui. Platform usulan serta referensi resmi di [topology](proposed-deployment-topology.md).

Status memiliki dua live health checks browser setiap60detik dan /health statis gateway. Public /checks/* memperlihatkan nama dependency. Host server-monitor.timer aktif setiap60detik; monitor membaca container state/health, tunnel ready/log categories, HTTP root lokal, RAM/disk dan power, lalu mengganti status.json. Ini real basic monitoring, bukan full uptime-history/alert-delivery platform. Root200 dapat menutupi API gagal; monitor lokal dapat gagal mendeteksi outage eksternal Cloudflare. Tidak ditemukan dedicated Prometheus/Kuma/history stack pada running containers. Riwayat uptime terstruktur, external probes, alert delivery/ack dan escalation NOT VERIFIED.

Runbook development-operations.md dan IND-012 menjelaskan backup-dev/restore-disposable, rehearsal sintetis historis, private archive/checksum dan larangan destructive restore. Metadata .backups:mode0700,10file,total30959bytes,lastmodified2026-10-20T13:02:31Z. Isi tidak dibaca. Keberadaan archive bukan keberhasilan recovery kini. Tidak ditemukan timer SITARA backup pada systemd list yang diperiksa; cron/remote scheduler tidak diaudit lengkap, sehingga scheduled backup host-wide NOT VERIFIED. Retensi/off-host/encryption/RPO/RTO dan restore staging belum ditetapkan atau diverifikasi. Jangan menjalankan wrapper development ke staging hanya karena nama DB keduanya sitara_dev.

## Findings dan prioritas

| ID | Severity | Evidence status | Finding dan evidence | Recommendation |
| --- | --- | --- | --- | --- |
| INF-01 | HIGH | VERIFIED | **HTTP publik tidak redirect ke HTTPS:** HEAD http:// pada kelima hostname mendapat 200 tanpa Location; HTTPS juga bekerja. HSTS tidak ditemukan pada respons yang diperiksa. | Redirect edge HTTPS; review Secure cookie dan forwarded scheme sebelum akses staf. |
| INF-02 | HIGH | VERIFIED | **Development interfaces tersedia publik:** GET dev/staging 200 berisi @vite/client; frontend Dockerfile menjalankan npm run dev; APP_ENV=local dan APP_DEBUG=false pada kedua backend. Tidak ada challenge Access dari vantage audit. | Batasi dev/staging ke anggota proyek; staging memakai artifact statis dan runtime non-demo setelah disetujui. |
| INF-03 | HIGH | VERIFIED | **Port data dan management proyek lain bind semua interface:** Docker/ss: PostgreSQL proyek lain :5433, Redis :6380, Dozzle :8889, Portainer HTTP :9000 bind 0.0.0.0 dan IPv6. DOCKER-USER kosong; aturan DNAT ada. Internet reachability dan autentikasi layanan tersebut NOT VERIFIED. | Review lintas pemilik proyek, batasi ingress/admin/data tanpa memutus aplikasi lain; uji jalur IPv4/IPv6 setelah otorisasi. |
| INF-04 | HIGH | VERIFIED | **Token connector inline pada unit systemd:** cloudflared-sitaradec memakai --token pada unit mode 0644, root service, tanpa NoNewPrivileges/ProtectSystem/PrivateTmp. Nilai token tidak dicetak. | Review pembatasan akses secret, penggunaan secret file yang didukung, service hardening dan kebutuhan rotasi; jangan mengubah tunnel otomatis. |
| INF-05 | HIGH | VERIFIED | **Aplikasi lain memiliki akses Docker socket:** Dozzle, Portainer dan wumbo_api memiliki bind /var/run/docker.sock dengan RW=true. Ini memperluas blast radius host yang juga menjalankan SITARA. | Minimalkan socket/API rights dan batasi management plane; jangan menganggap mount read-only saja mengamankan Docker API. |
| INF-06 | HIGH | PARTIALLY VERIFIED | **Backup/recovery belum siap untuk penggunaan klinis:** Runbook/rehearsal historis hanya development/disposable. Metadata .backups ada, tetapi scheduled/off-host/encrypted backup, RPO/RTO dan restore terbaru dev/staging belum terbukti. | Tetapkan policy dan jadwal; uji restore terisolasi dengan evidence setelah izin. Tidak membaca archive pada audit. |
| INF-07 | MEDIUM | VERIFIED | **Storage backend tidak persisten:** Kedua backend memiliki /app/storage tetapi tidak ada mount storage; writable container layer berbeda dan hilang saat recreate. PostgreSQL/Redis memiliki volume terpisah. | Rancang volume/private object storage per environment dan backup yang konsisten. |
| INF-08 | MEDIUM | VERIFIED | **Development tidak otomatis pulih saat reboot:** Lima container sitara-independent memiliki RestartPolicy=no; staging dan gateway unless-stopped. Healthy bukan jaminan auto-restart atau recovery dari unhealthy. | Usulkan restart policy/recovery runbook setelah persetujuan; tidak melakukan reboot/restart test. |
| INF-09 | MEDIUM | VERIFIED | **Gateway menghubungkan dua jaringan data environment:** Gateway anggota sitara-independent_internal dan sitara-staging_internal, sama dengan backend/DB/Redis; Docker network Internal=false untuk keduanya. Nama internal bukan flag isolasi egress. | Pisahkan edge/app/data network per environment; gateway hanya ke environment ingress, bukan data network. |
| INF-10 | MEDIUM | VERIFIED | **Secret aplikasi tersedia pada container PostgreSQL staging:** compose.staging.yaml memberi seluruh .local/staging.env ke postgres; metadata menunjukkan APP_KEY dan konfigurasi aplikasi ikut tersedia. | Batasi environment tiap service pada nilai yang diperlukan; secret aplikasi hanya pada runtime yang membutuhkan. |
| INF-11 | MEDIUM | VERIFIED | **Tidak ada resource limits/log rotation eksplisit SITARA:** Sebelas container SITARA: Memory=0 dan NanoCpus=0; LogConfig=json-file tanpa max-size/max-file; daemon tidak memberi opsi rotasi yang ditemukan. | Tetapkan budget CPU/RAM/pids dan rotasi log setelah pengukuran; hindari perubahan global mendadak. |
| INF-12 | MEDIUM | PARTIALLY VERIFIED | **API subdomain bukan endpoint SPA terpisah yang siap:** api /api/* meneruskan ke dev; /sanctum/csrf-cookie pada port18083 mengembalikan 404; frontend credentials=same-origin dan kedua allowlist tidak memasukkan api hostname. | Pertahankan same-origin API per environment; jangan arahkan staging ke API dev atau memperluas cookie ke parent domain. |
| INF-13 | MEDIUM | VERIFIED | **Monitoring masih terbatas:** status adalah halaman browser dengan polling60detik; /health hanya gateway, /checks/* meneruskan health aplikasi. Host timer60detik memeriksa container/tunnel/HTTP/RAM/disk dan menyimpan status.json. | Tambah history, alert delivery/ack dan external synthetic probe; detailed metrics tetap privat. |
| INF-14 | MEDIUM | VERIFIED | **Docs/status terbuka dan health detail ikut publik:** GET tanpa cookie mendapat200 pada docs/status dan status /checks/* mengungkap nama dependency postgres/redis. Docs hanya panduan ringkas, bukan raw repository. | Auth anggota proyek untuk dokumentasi internal; status publik hanya ringkasan, detail dependency/metrics privat. |
| INF-15 | MEDIUM | PARTIALLY VERIFIED | **Proxy trust dan Secure cookie dev belum diselesaikan:** APP_URL dev localhostHTTP; SESSION_SECURE_COOKIE dev unset. Source bootstrap tidak mengatur trustProxies, gateway tidak menetapkan kontrak forwarded scheme/client IP. Runtime cookie/auth session tidak diuji. | Tentukan trusted proxy chain dan header sanitization, URL dan secure-cookie per host; uji tanpa membuka trust wildcard. |
| INF-16 | MEDIUM | PARTIALLY VERIFIED | **Gangguan konektivitas edge sesaat:** HTTPS staging awal timeout5detik/handshake timeout; IPv4 recheck berhasil200 dan TLS verified. Journal connector2jam:18 edge-closed,9 terminated,9 registered; error/warning ada. | Korelasikan network/connector health dan external probes; tidak menyimpulkan 1033, akar penyebab, atau mengganti transport dari satu snapshot. |
| INF-17 | MEDIUM | NOT CONFIGURED | **Queue worker/scheduler SITARA belum didefinisikan:** Tiga Compose yang diperiksa hanya app/frontend/DB/Redis/nginx/gateway; queue driver Redis ada, source after_commit=false. Tidak ada service worker/scheduler SITARA. | Tambahkan hanya saat job/use case disetujui; durable after-commit/dedup dan runbook sebelum notifikasi klinis. |
| INF-18 | LOW | VERIFIED | **Dokumentasi deployment tidak sesuai keadaan sekarang:** README menyebut staging/public tunnel belum disiapkan; handoff cloudflare-routes.json masih PENDING, tetapi kelima hostname sudah merespons. | Rekonsiliasi runbook/provenance melalui perubahan dokumentasi yang direview kemudian; jangan menimpa dokumen lama pada audit. |
| INF-19 | MEDIUM | NOT VERIFIED | **Role DB least privilege belum terverifikasi:** Runbook menyebut bootstrap superuser development; Compose memakai POSTGRES_USER sebagai runtime credential. Atribut role aktual tidak di-query. | Review role runtime vs migrator/backup dengan audit metadata terotorisasi; tanpa mengakses pasien. |
| INF-20 | LOW | BLOCKED | **Control-plane Cloudflare belum dapat diaudit:** Tidak ada sesi/API Cloudflare terautentikasi yang digunakan. DNS resolution dan respons edge terverifikasi, tetapi CNAME persis, account ownership, Access policy, TLS mode dan Published Routes tidak diverifikasi di dashboard. | Minta evidence/export teredaksi dari pemilik Cloudflare sebelum remediation; tidak memakai connector token untuk management API. |

## Kesimpulan readiness dan dokumen acuan

Environment isolation **PARTIAL**: data/Redis/key terpisah, tetapi storage/recovery/network/secret distribution dan readiness staging belum memadai. Lima origin dan HTTPS beroperasi pada snapshot. API dev alias belum cocok sebagai shared backend untuk dua environment. Infrastruktur belum layak untuk clinical production; 17 keputusan klinis TASK003 tetap OPEN dan tidak diselesaikan oleh healthcheck.

Baca [topology usulan](proposed-deployment-topology.md) dan [remediation plan](infrastructure-remediation-plan.md). Remediation, perubahan runbook lama, build/deploy maupun TASK005 belum dijalankan. Wajib persetujuan eksplisit pengguna sebelum langkah tersebut; audit ini hanya membuat lima dokumen yang diminta.
