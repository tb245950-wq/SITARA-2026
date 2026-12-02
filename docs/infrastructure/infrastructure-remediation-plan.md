# SITARA Infrastructure Remediation Plan

Tanggal audit: 2026-10-22; snapshot utama sekitar 08:43–08:50 UTC (04:43–04:50 America/New_York). **AUDIT ONLY.** Tidak ada build, deploy, restart/reload, perubahan DNS/firewall/Compose/source, instalasi paket, migrasi, atau akses record pasien.

**PLAN ONLY — semua remediasi belum dijalankan. Status bukti untuk keadaan existing ada pada findings audit; status target di bawah NOT CONFIGURED atau BLOCKED.** Severity bukan bukti eksploitasi. Prioritas disusun untuk mengurangi risiko hostbersama dan akses publik sebelum staging diperluas.

| Urutan / objective | Finding IDs / bukti status | Scope usulan dan dependency | Deliverables/acceptance yang harus dibuktikan | Approval gate / owner konsultasi |
| --- | --- | --- | --- | --- |
| 1. Tetapkan ownership dan scope perubahan | INF-03/05/20; VERIFIED risiko konfigurasi, BLOCKED control-plane | Inventory owner semua publishedport dan connector; pilih maintenancewindow dan remoteaccess fallback; dapatkan Cloudflare export teredaksi | Daftar route/owner/policy, blast-radius, fallback/rollback dan izin spesifik; tidak perlu token dicetak | User, pemilik proyek lain, pemilik Cloudflare. Belum mendapat otorisasi perubahan |
| 2. Batasi transport dan akses nonproduction | INF-01/02/14/15; VERIFIED/PARTIALLY VERIFIED | HTTPSredirect, membershipdev/staging/docs, sanitizationstatus; scope trustedproxy/cookie perhost | HTTP301/308keHTTPS, TLSverified, authorizeduser dapat masuk, unauthorizeddeny/challenge, CSRF/auth tetap berfungsi; detailstatus tidak publik | User dan security/operasional; perubahan edge/proxy/cookie harus direview dahulu |
| 3. Tutup host/data/management exposure yang tidak diperlukan | INF-03/05; VERIFIED | Koordinasi port5433/6380/8889/9000 dan servicehost lain; review Dockerforwarding/IPv6 dan socketrights | Exposurematrix disetujui, data ports private, management via approvedaccess, filtering IPv4/IPv6 tervalidasi tanpa memutus aplikasi lain | User serta pemilik tiapproyek; firewall/Dockerchanges belum diizinkan |
| 4. Lindungi connector secrets dan stabilitas tunnel | INF-04/16/20; VERIFIED/PARTIALLY VERIFIED/BLOCKED | Secretstorage/servicehardening; korelasi journal, ready, externalprobes dan network; jangan ganti transport tanpa diagnosis | Secret tidak world-readable/inline saat desain diterapkan, rightsminimal, ready/health dan reconnecthistory; perubahan teruji dengan rollback/fallback | User/pemilikCloudflare; rotasi perlu rencana agar connector tidak terputus |
| 5. Perkuat environment boundary | INF-07/09/10/12/19; VERIFIED/PARTIALLY VERIFIED/NOT VERIFIED | Edge/app/data networks; storage perenvironment; leastprivilege DB/secret minimal; pilih same-originAPI | Dev/staging tidak saling akses DB/session/cache/files; PG tidak menerimaAPP_KEY; auth/CORSnegativecases; upload/recreatepersist dengan data sintetis | User dan security/DBowner; tidak ada query role/realdata saat ini |
| 6. Buat staging reproducible dan recoverable | INF-06/08/11/18; VERIFIED/PARTIALLY VERIFIED | Review dirtytree/artifact; pinimage; staticfrontend; restartpolicy; resourcebudget/logrotation; recoverability | Artifactmanifest/digests, APP_ENV target non-demo, debugoff, controlledrestart/recreatechecks, logcap dan capacityevidence; runbook sesuai actualstate | User; Dockerbuild/recreate/restart memerlukan izin eksplisit dan scope tersendiri |
| 7. Siapkan backup dan restore evidence | INF-06/07/19; PARTIALLY VERIFIED | Setujui RPO/RTO/retensi/encryption/offhost; rolebackup; DB+files snapshotcontract | Scheduledbackupage, integritydan offhostevidence, restore rehearsal disposable terbaru dengan measuredrecovery; tidak overwrite realdata | User dan pemilik data/privacy; aksesbackup serta retensi memerlukan approval |
| 8. Monitoring dan alerting yang dapat diandalkan | INF-11/13/14/16; VERIFIED/PARTIALLY VERIFIED | Historyplatform ringan lebihdulu, externalcheck, metricsprivate, alertowner/channel; budgets host | History uptime, root/API checks terpisah, expiry/resourcealerts, testdelivery/ack terotorisasi; sanitizedpublicpage; sensitiflog tidak ikut | User dan penerima alert; instalasi/build serta pengiriman pesan belum diizinkan |
| 9. Dokumentasi dan queue sesuai kebutuhan nyata | INF-17/18; NOT CONFIGURED/VERIFIED | CuratedMkDocs/docsaccess; workerhanya setelah approvedusecase; runbookupdate terpisah | IDs/NOTVERIFIEDdipertahankan, no rawsecret/evidencepublish; queuedurableaftercommit/dedup tests bila fitur diotorisasi | User/PM/QA dan clinicalowner bila menyentuh notifikasireferral |

## Change control dan rollback minimal

Sebelum tiap perubahan: scope konkret, konfigurasi proposed yang dapat direview, baseline/checks read-only, owner, backup/fallback, dampak ke Debian/SITARA/proyek lain, waktu perubahan dan rollbacktarget. Izin audit bukan izin remediasi. Persetujuan elapsedtime/diam tidak dianggap persetujuan perubahan; buildDocker tetap perlu persetujuan eksplisit pengguna. Tidak perlu mematikan/reboot/sleephost untuk melaksanakan rencana secara default.

Setelah perubahan terotorisasi: buktikan hostname/HTTP/TLS/localupstream, auth/CSRF dan isolation, lihat resource/reconnect/history, catat evidence dan perbarui status VERIFIED sesuai hasil nyata. Jika gagal, jalankan rollback yang telah disetujui; jangan resetGit, menghapusvolume atau menimpa data. Publicstatus safe dan capability klinis tetap dibatasi oleh gateTASK003.

## Keputusan infrastruktur yang masih dibutuhkan

- Pemilik Cloudflare dan role penerima export/Accesspolicy; account/publishedroutes belum diperiksa.
- Siapa boleh mengakses dev/staging/docs/detailedmonitoring dan siapa menerima alert.
- Masa depan api hostname: dev alias sementara, kebutuhan externalclient, dan kapan production benar-benar ada.
- Pemilik port/proyek lintas host, toleransi downtime dan fallback akses Debian.
- Storage/backend persistence dan backupkeycustody, RPO/RTO/retensi/offhost lokasi.
- Budget host untuk monitoring/build, resource/log caps dan artifactregistry/releaserollbackowner.

## Recommended TASK 005

**Infrastructure Remediation Design & Change Approval Package**: siapkan diff/proposal konfigurasi yang terisolasi dan dapat direview untuk HTTPS/accesscontrol, secret/tunnelhardening serta environmentboundary; sertakan resourcebudget, dampak lintasproyek, acceptance dan rollback. Mulai dari INF-01–05 dan aksescontrol-plane, lalu persistence/recovery. TASK005 hanya setelah otorisasi baru; jangan langsung deploy atau build. Alasannya: konektivitas existing bekerja, tetapi perubahan hostbersama/tunnel/firewall dapat memutus proyek lain bila tidak disiapkan konkret.

Infrastructure readiness saat ini **NO-GO untuk clinical production**; operasi dev/origin **PARTIAL** untuk target enterprise staging/docs/monitoring. Kelima subdomain audit COMPLETE tidak berarti seluruh finding ditutup.
