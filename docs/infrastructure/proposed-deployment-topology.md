# SITARA Proposed Deployment Topology

Tanggal audit: 2026-10-22; snapshot utama sekitar 08:43–08:50 UTC (04:43–04:50 America/New_York). **AUDIT ONLY.** Tidak ada build, deploy, restart/reload, perubahan DNS/firewall/Compose/source, instalasi paket, migrasi, atau akses record pasien.

**RECOMMENDATION ONLY — NOT CONFIGURED.** Diagram dan pilihan platform berikut bukan deployment manifest atau persetujuan build. Fakta kondisi existing ada pada audit/inventory; label NOT CONFIGURED di sini berarti arsitektur target belum diterapkan.

## Target boundaries

```mermaid
flowchart TD
    Member[Authorized project member] --> Edge[Cloudflare edge TLS and access policy]
    Observer[Independent uptime probe] --> Edge
    Edge --> Tunnel[Outbound tunnel connector]
    Tunnel --> DevIngress[Dev ingress loopback18081]
    Tunnel --> StgIngress[Staging ingress loopback18082]
    Tunnel --> ApiAlias[API alias loopback18083 with explicit environment]
    Tunnel --> Docs[Private curated docs loopback18084]
    Tunnel --> Status[Sanitized status loopback18085]
    DevIngress --> DevUI[Development frontend]
    DevIngress --> DevAPI[Development Laravel API]
    StgIngress --> StgUI[Immutable staging frontend]
    StgIngress --> StgAPI[Staging Laravel API]
    ApiAlias --> DevAPI
    DevAPI --> DevDB[Dev PostgreSQL private volume]
    DevAPI --> DevRedis[Dev Redis private volume]
    DevAPI --> DevFiles[Dev private storage]
    StgAPI --> StgDB[Staging PostgreSQL private volume]
    StgAPI --> StgRedis[Staging Redis private volume]
    StgAPI --> StgFiles[Staging private storage]
    DevWorker[Dev worker when approved] --> DevRedis
    StgWorker[Staging worker when approved] --> StgRedis
    Monitor[Private monitoring and history] --> DevIngress
    Monitor --> StgIngress
    Monitor --> Status
    DevDB --> Backup[Encrypted off-host backup under approved policy]
    StgDB --> Backup
    DevFiles --> Backup
    StgFiles --> Backup
```

Tidak menggambar worker/notifikasi sebagai sudah tersedia. Worker memakai environment DB/Redis/storage yang sama dengan API terkait dan memerlukan job-contract yang disetujui. Source change tidak otomatis dirilis. Diagram menggunakan port existing untuk fungsi yang sama; pemisahan network target dan platform belum dikonfigurasi.

## Routing dan API topology yang direkomendasikan

| Entry | Target yang diusulkan | Network/data boundary | Status target |
| --- | --- | --- | --- |
| dev.sitaradev.my.id:18081 | Dev ingress; /api/* dan bootstrapCSRF->dev Laravel; /->dev frontend | dev edge/app/data networks terpisah | NOT CONFIGURED penuh; routing dasar existing VERIFIED |
| staging.sitaradev.my.id:18082 | Staging ingress; same-origin /api danCSRF->staging Laravel; /->static artifact | staging edge/app/data networks terpisah, tanpa akses devDB | NOT CONFIGURED penuh; routing dasar existing VERIFIED |
| api.sitaradev.my.id:18083 | Sementara dokumentasikan eksplisit dev alias, akses terbatas; jangan dianggap production API | Hanya jalurAPIdev; tidak berbagi ke staging | Existing alias VERIFIED; pembatasan/desainfinal NOT CONFIGURED |
| docs.sitaradev.my.id:18084 | Curated documentation site dengan membership access | Docs network/storage tidak punya credential klinis/DB access | NOT CONFIGURED sebagai private full portal |
| status.sitaradev.my.id:18085 | Ringkasan availability teredaksi; detaildashboard lewat authenticated policy/path | Tidak memproxy raw metrics/logs/DB dependency langsung ke publik | NOT CONFIGURED sebagai safe history service |

Pilihan utama: **same-origin API per environment**, sehingga tidak memerlukan tambahan subdomain untuk fungsi SPA. Jika external client benar-benar diperlukan, usulkan api-dev.sitaradev.my.id dan api-staging.sitaradev.my.id dengan backend masing-masing dan policy auth tersendiri. Ini nama usulan, **NOT CONFIGURED**, bukan DNS yang dibuat. Port tambahan harus direservasi setelah inventory; jangan memberi angka yang diklaim bebas tanpa pemeriksaan. Nama api apex sebaiknya hanya mendapat fungsi production setelah production environment, consumers dan authority disepakati; jangan diam-diam memindahkannya dari dev.

CORS exact allowlist, host-only session cookies berbeda per environment, Secure/HttpOnly/SameSite sesuai threat model, CSRF tetap aktif. Jangan share APP_KEY/session store untuk mempermudah lintas host. External API client auth harus dirancang berdasarkan kebutuhan nyata; tidak mengubah Sanctum sekarang. Setelah approval, uji trustedproxy/clientIP/HTTPS inference, CORS positif/negatif dan CSRF tanpa weakening controls.

## Network dan TLS

Pisahkan ingress-facing network dari app dan data network perenvironment. Edge tidak bergabung langsung ke DB/Redis network. API/worker dapat akses DB/Redis sendiri dengan runtime leastprivilege; frontend tidak punya DBcredential. Docs/monitoring tidak membawa APP_KEY atau DBcredential. Setiap PostgreSQL/Redis instance dan volume unik; tanpa hostport. Penggunaan nama network internal tidak cukup; tetapkan egress policy sesuai kebutuhan dependency/provider. Hindari fullhostnetwork/dockersocket untuk app.

TLS browser->Cloudflare harus mandatoryHTTPS dengan redirect dan policyheaders yang direview. Tunnel terenkripsi menuju connector; HTTP connector->loopback tidak membutuhkan origin publiccertificate selama trustboundary benar. Bila connector/proxy melintasi host atau network tidak dipercaya, rancang HTTPS/mTLS origin dengan verification, bukan noTLSVerify. Perketat trustedproxy hanya hops yang diketahui dan sanitasi headers di trusted boundary. Jangan membuka port80/443VPS semata untuk tunnel bila tidak diperlukan proyek lain; review pemilik layanan dahulu.

Connector host/network-host dapat mencapai portloopback existing. Jika kelak memakai bridgeconnector, gunakan topology/routing yang disetujui, karena127.0.0.1 di container bukan host. Review connector privilege/secretmount, servicehardening, readiness dan restart/backoff tanpa mengganggu tunnel Debian/proyek lain. Akses Cloudflare control-plane masih BLOCKED; implementasi routing memerlukan pemilik account dan export konfigurasi teredaksi.

## Dokumentasi: pilihan platform dan akses

Usulan: **MkDocs static site** dengan curated source tree dan artifact versioned, cocok dengan Markdown repository sekarang. MkDocs mendukung Markdown dan relative links; file non-Markdown dapat ikut tersalin, sehingga jangan menunjuk seluruh docs/ mentah sebagai publish root. Gunakan allowlist konten dan review evidence/secrets sebelum build. Rujukan: [MkDocs writing docs](https://www.mkdocs.org/user-guide/writing-your-docs/). Tidak ada tool/plugin dipasang atau site dibuild.

| Materi | Penyajian usulan | Batasan |
| --- | --- | --- |
| BPMN | Embed viewer bpmn-js self-hosted dan download .bpmn berversi | Renderer bukan formal validation/approval; jangan upload internal workflow ke demo publik |
| ERD | Diagram Mermaid dari source terkontrol; sertakan versi draft/approved | Diagram bukan live database export |
| ADR, business rules, guides | Markdown dengan nav/index, owner/status/revisi | Pertahankan ID dan histori keputusan |
| API docs | OpenAPI spec yang direview dan viewer statis Redoc | Jangan mengklaim spec mencakup clinical API yang belum ada; nonaktifkan live calls ke data nyata |
| Traceability | Tabel FR/rule/decision dengan link dan acceptance evidence | Jangan mengubah NOT VERIFIED menjadi pass karena dipublikasikan |

Rujukan kapabilitas: [bpmn-js viewer/modeler](https://bpmn.io/toolkit/bpmn-js/), [Mermaid ERD](https://mermaid.js.org/syntax/entityRelationshipDiagram.html), [Redoc](https://redocly.com/docs/redoc). Pilihan plugin/integrasi konkret harus direview kompatibilitas/lisensinya; tidak diuji pada audit.

Dokumentasi internal JMC sebaiknya hanya anggota proyek berwenang; repository membership dan SSO/edge Access policy disetujui pemilik. Gunakan defaultdeny dan onboarding/offboarding, pertimbangkan halaman stakeholder dengan subsetkonten. Access control berada di edge/authproxy, bukan mengandalkan URL rahasia atau robots.txt. [Cloudflare self-hosted HTTP application guidance](https://developers.cloudflare.com/cloudflare-one/access-controls/applications/http-apps/). Kemampuan platform bukan bukti Access sekarang aktif. Jangan mempublikasikan TASK001–004 otomatis.

## Monitoring bertahap sesuai kapasitas host

Usulan awal: history dan alerting availability ringan, misalnya Uptime Kuma yang mendukung notification/statuspages; tetap pilih versi/policy setelah capacityreview. [Sumber resmi Uptime Kuma](https://github.com/louislam/uptime-kuma). Probe eksternal independen diperlukan untuk Cloudflare/DNS/TLS outage; localhealth saja tidak cukup. Monitoring satu host dapat ikut mati saat hostmati, sehingga externalwatcher memberi cakupan berbeda.

Untuk resource/container time-series, evaluasi Prometheus+NodeExporter dan cAdvisor dengan batasresource/retensi serta network privat; jangan expose exporter/metrics keinternet. [NodeExporter guide](https://prometheus.io/docs/guides/node-exporter/), [cAdvisor guide](https://prometheus.io/docs/guides/cadvisor/). Mengingat RAMavailable~3.1GiB saat audit, jangan menganggap fullstack aman tanpa sizing; platform tidak dipasang pada TASK004.

Minimumchecks: ingressroot dan API readiness terpisah; backend/PG/Redis readiness internal; state/unhealthy/restart/OOM; CPU/RAM/swap/disk/inodes; certificateexpiry; tunnelready dan reconnectrate; queuefailure/lag saat worker tersedia; backupage/restorestatus. Public status hanya aggregate operational/degraded/unavailable tanpa containername, privateIP, dependency topology, stacktrace atau patientcounts. Authenticateddashboard boleh detail sesuai role. Alert owner/channel, repeatwindow, dedup, acknowledgement/escalation dan maintenancewindow perlu disetujui; tidak ada pesan dikirim dari audit.

## Backup, release dan rollback

Tetapkan RPO/RTO/retensi dan classification sebelum memilih jadwal. Backup DB dan privatefiles dengan konsistensi yang dijelaskan, encryptoffhost, keycustody terpisah, integritycheck dan restore rehearsal terisolasi. Redis sessions/cache biasanya disposable menurut policy; queue/job durability memerlukan rancangan tersendiri, bukan menyamakan semua Redis data. Backup config/secret dilakukan terkontrol tanpa memasukkannya ke Git/report. Redundancy/HA bukan kemampuan yang telah tersedia pada satu host ini.

Release yang diusulkan: review dirtytree dan baseline, pin artifact digest/commit, build sekali pada tahap yang diizinkan, promote artifact yang sama ke staging dengan config/secret terpisah, jalankan checks/UAT terotorisasi, lalu approvalrelease. Simpan priorimage digest/configrevision dan backup evidence. Jangan recreate dari mutablelatest tanpa provenance. Storagepersisten harus siap dahulu.

Rollback: pilih prior artifact/config yang kompatibel, lakukan change window dan smokechecks; perubahan schema/data memerlukan rencana terpisah dan approval, bukan auto migrate:rollback. Jangan memakai down -v/prune/reset sebagai deployment. Deploy/restart/cert/DNS/firewall change harus diotorisasi eksplisit; TASK004 tidak melakukannya. Keputusan klinis17OPEN tetap terpisah dari sign-off infrastruktur.
