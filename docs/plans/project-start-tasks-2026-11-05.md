# SITARA — task dan todo untuk memulai pekerjaan berikutnya

Tanggal: 2026-11-05  
Status: progres dicatat 2026-11-05; lihat checklist tiap task.

## Mulai dari mana?

Mulai dengan **T-01: baseline dan review perubahan lokal**, lalu **T-02: cocokkan fitur yang ada dengan requirements**. Keduanya aman dilakukan tanpa mengubah database, akun, layanan, atau deployment. Setelah kondisi nyata repo jelas, pilih jalur:

- **Jalur produk (disarankan):** tutup blocker review Phase 4 sebelum mengimplementasikan Patient Identity/Intake.
- **Jalur infrastruktur:** review paket TASK 010 dengan operator. Deployment tetap menunggu persetujuan dan seluruh gate di runbook.

Jangan mulai dari menambah schema/model pasien. Register requirements, open decisions, dan decision package menyatakan implementation gate Phase 4C masih tertutup.

## Backlog berurutan

### T-01 — Pastikan baseline repo dan lindungi perubahan yang sudah ada

**Prioritas:** P0 · **Status:** DONE (snapshot awal) · **Jenis:** read-only

Todos:

- [x] Catat branch `main`, HEAD `9203733`, dan daftar file changed/untracked saat pekerjaan dimulai.
- [x] Catat laporan TASK 006–010 dan bedakan keadaan awal arsip dari dokumen orientasi/backlog/inventory yang dibuat setelah pemulihan.
- [x] Baca instruksi lokal; pertahankan perubahan yang sudah ada dan jangan jalankan operasi destructive.
- [x] Jangan reset, checkout paksa, menghapus file, atau meng-commit perubahan lama.

**Selesai bila:** ada catatan baseline yang bisa dibandingkan dengan status Git sebelum perubahan; file asal snapshot tetap utuh.

### T-02 — Inventarisasi fitur yang benar-benar ada

**Prioritas:** P0 · **Status:** PARTIAL · **Jenis:** read-only

Todos:

- [x] Petakan route frontend/API, model/migration, test source, dan layanan Compose pada inspeksi statis.
- [x] Bedakan keberadaan source/test dari runtime verification; test tidak dijalankan dan runtime tidak diklaim aktif.
- [x] Catat TASK 010 sebagai paket persiapan, bukan bukti deployment.
- [ ] Lanjutkan pemetaan tiap capability ke atomic FR dan evidence setelah scope increment dipilih.

**Selesai bila:** daftar fitur dan gap punya rujukan file/evidence dan tidak membuat klaim runtime yang belum dibuktikan. Inventory awal ada di [codebase inventory](../reports/codebase-inventory-2026-11-05.md); pemetaan atomic FR masih terbuka.

### T-03 — Tetapkan sasaran increment berikutnya

**Prioritas:** P0 · **Status:** DONE · **Jenis:** keputusan scope

Todos:

- [x] Berdasarkan permintaan pengguna, lanjutkan review produk sampai T-04 dan siapkan Docker development.
- [x] Batas produk: kerjakan review dokumen Phase 4; jangan mengarang keputusan klinis/privacy.
- [x] Batas infrastruktur: Compose tersedia; akses Docker daemon dicoba. Tidak ada migration atau deployment yang dijalankan.

**Selesai bila:** satu increment dipilih dengan owner dan acceptance yang jelas. Jika dua jalur sama-sama dibutuhkan, urutkan dan jangan campur gate-nya.

### T-04 — Tutup keputusan yang memblokir desain Identity/Intake

**Prioritas:** P1 · **Status:** PARTIAL / BLOCKED · **Prasyarat:** owner/otoritas bisnis, klinis, dan privacy tersedia

Progress dan todos:

- [x] Tinjau open-decision register dan Phase 4B decision package yang sudah disiapkan; lima inherited blocker groups masih OPEN dan tidak ada blocker baru yang ditandai RESOLVED.
- [ ] Otoritas bisnis menetapkan matching pasien, ambang review/daftar ulang, pengecualian, serta aturan unique key dan format RM (P4-B01 / O-ADM-01).
- [ ] Otoritas terkait menyetujui matriks field per kanal/varian, kebutuhan consent, bukti consent, dan kriteria kelengkapan record awal (P4-B02 / O-ADM-07).
- [ ] Otoritas klinis/privacy menyetujui matriks akses tindakan × objek × role/assignment × scope × field, termasuk akses pasien dan disclosure minimum Admin (P4-B03 / O-PSY-04 dan O-CLN-03).
- [ ] Pemilik privacy menetapkan retention, klasifikasi data, koreksi/ekspor/penghapusan, dan batas synthetic vs real data (P4-B04 / O-MGT-02).
- [x] Catat konflik sumber yang berdampak pada scope; status canonical tidak diubah.

**Selesai bila:** setiap jawaban menyebut keputusan, otoritas, tanggal, sumber, pengecualian, serta FR/flow terdampak. Persetujuan untuk mengerjakan task ini tidak menggantikan keputusan tersebut; permintaan review yang belum dijawab bukan approval.

### T-05 — Review dan kunci revisi desain untuk scope pertama

**Prioritas:** P1 · **Status:** BLOCKED · **Prasyarat:** T-04 selesai

Todos:

- [ ] Review ERD, data dictionary, state transition, API contract, audit/privacy behavior, dan planned test cases terhadap keputusan T-04.
- [ ] Catat reviewer dan hasil review untuk revisi artefak yang tepat; tutup komentar atau daftar perubahan.
- [ ] Lengkapi acceptance criteria dan test cases yang memiliki hasil tegas, termasuk akses ditolak, duplicate review, dan failure/race cases yang relevan.
- [ ] Perbarui implementation gate dengan scope yang disetujui dan otorisasi eksplisit sebelum perubahan klinis dimulai.

**Selesai bila:** revisi desain diketahui, reviewer/otoritas tercatat, blocker untuk scope tertutup, dan izin implementasi scope itu eksplisit.

### T-06 — Implementasikan satu vertical slice yang disetujui

**Prioritas:** P2 · **Status:** NOT STARTED · **Prasyarat:** T-05 selesai dan izin implementasi tercatat

Todos:

- [ ] Pecah scope kecil menjadi kontrak API, perubahan database, policy, UI states, audit, dan migrasi bila diperlukan.
- [ ] Implementasikan hanya slice yang lolos gate; hindari memperluas ke appointment, workflow klinis, notifikasi, atau integrasi lain tanpa FR dan gate masing-masing.
- [ ] Tambahkan tests/evidence berdasarkan acceptance criteria yang disetujui.
- [ ] Dokumentasikan hasil, kekurangan, dan status verifikasi; jangan menandai FR PASS tanpa seluruh evidence yang diwajibkan.

**Selesai bila:** slice berjalan sesuai acceptance yang disepakati, regression yang relevan lulus, evidence tersimpan, dan gap tersisa dinyatakan jelas.

## Jalur paralel infrastruktur (jika dipilih pada T-03)

### I-01 — Review paket TASK 010 bersama operator

**Prioritas:** P1 · **Status:** TODO · **Batas:** review saja

- [ ] Periksa target development, release naming, isolasi image, bukti recovery, preflight PostgreSQL, dan prosedur rollback di `TASK010_RESULT.md`.
- [ ] Verifikasi prasyarat dan nilai konfigurasi di lingkungan target secara lokal tanpa mencetak secret.
- [ ] Catat temuan operator dan keputusan lanjut. `READY_FOR_OPERATOR_REVIEW` bukan izin menjalankan deployment.

**Selesai bila:** operator menyetujui atau meminta revisi atas prosedur dan target secara tertulis.

### I-02 — Siapkan dan rehearsal release development setelah review

**Prioritas:** P2 · **Status:** BLOCKED · **Prasyarat:** I-01 dan persetujuan operator untuk rehearsal

- [ ] Buat ulang manifest source dari working tree yang sudah disetujui; jangan mengandalkan HEAD karena working tree awal dirty.
- [ ] Build image release development terpisah sesuai runbook dan periksa provenance/isi sebelum aktivasi.
- [ ] Rehearsal migration hanya pada target disposable dan validasi backup/recovery sesuai prosedur.
- [ ] Simpan log/evidence yang sudah disanitasi.

**Selesai bila:** image, rehearsal dan bukti recovery memenuhi acceptance operator; belum termasuk deployment development.

### I-03 — Aktivasi development

**Prioritas:** P3 · **Status:** BLOCKED · **Prasyarat:** I-02 lulus dan persetujuan deployment eksplisit

- [ ] Ikuti hanya urutan aktivasi dan rollback yang direview operator.
- [ ] Jalankan smoke/regression yang disyaratkan dan simpan hasil tanpa secret.
- [ ] Hentikan dan laporkan bila identitas database/cluster, release, backup, atau health check tidak cocok.

**Selesai bila:** layanan development yang disetujui lolos verifikasi pascaaktivasi dan hasilnya didokumentasikan.

## Urutan ringkas

`T-01 → T-02 → T-03 → T-04 (menunggu otoritas) → T-05 → T-06`

Jalur Docker yang diminta: Compose sudah tersedia. Akses/build/start dicoba, tetapi Docker daemon di environment menolak akses (`permission denied` pada `/var/run/docker.sock`); image dan container belum dibuat. Ikuti batas `AGENTS.md`: jangan bypass pembatasan dengan sudo atau perubahan permission socket. Lanjutkan setelah akses daemon diberikan melalui jalur environment yang sah.

Semua status di atas adalah rencana berdasarkan dokumen dan keadaan repo saat pemulihan. Ubah status hanya setelah pekerjaan dan evidence terkait benar-benar tersedia.
