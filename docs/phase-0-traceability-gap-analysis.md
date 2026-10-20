## Pembaruan aktif — Independent Fresh Rebuild (2026-10-20)

Matriks dan gap di bawah penanda HISTORIS adalah snapshot audit sebelumnya. G01 tidak lagi menjadi blocker: repository lama tidak digunakan. Tidak boleh mengakses GitLab internal.

Register aktif: [requirement verification](requirements/verification-register.md). Matriks aktif: [traceability](requirements/traceability.md). Pembaruan Phase 4 (2026-10-20): register canonical kini berhasil dibaca melalui connected Notion, dengan tepat 37 ID asli/detail. Acceptance implementasi seluruh 37 FR tetap NOT VERIFIED; tidak dibuat ID/teks rekaan. Kegagalan akses di bawah adalah snapshot historis, bukan blocker akses saat ini.

Gap aktif: refinement/konflik source, matching/re-register, field/consent, patient access approval, review ERD/dictionary dan evidence acceptance. Lihat [open decisions Phase 4](requirements/open-decisions.md). Foundation independen tidak bergantung pada repository perusahaan.

---

## HISTORIS — snapshot discovery awal (superseded)

# SITARA — Requirement Traceability & Gap Analysis

Status: **BLOCKED** untuk pemetaan individual; **NOT VERIFIED** untuk kelengkapan canonical.
Evidence dasar: [laporan discovery](phase-0-discovery.md), E01–E10.

## Aturan pencatatan

Status dalam dokumen ini hanya status hasil discovery. Status requirement canonical tidak diubah atau diasumsikan. Target 37 berasal dari permintaan pengguna; jumlah, ID, teks, dan cakupan belum diverifikasi terhadap sumber.

Tidak dibuat 37 ID atau requirement placeholder karena hal tersebut dapat menyerupai daftar canonical yang sebenarnya. Setiap baris individual baru boleh ditambahkan setelah ID dan teks sumber dibaca.

## Matriks saat ini

| Cakupan | ID canonical | Requirement / acceptance criteria | Sumber + revisi + locator | PRD | Architecture / ADR | ERD / dictionary | Validation register | Evidence acceptance | Status discovery |
|---|---|---|---|---|---|---|---|---|---|
| Target 37 FR, baris agregat; bukan satu FR | Belum diketahui | Belum dibaca | Tidak tersedia | Belum dibaca | Belum dibaca | Belum dibaca | Belum dibaca | Belum dibaca | BLOCKED |

Teridentifikasi dari sumber canonical: **0 / target 37**. Terpetakan secara individual: **0 / target 37**. Ini mengukur bukti yang tersedia pada audit, bukan kemajuan implementasi.

Kolom setiap FR setelah sumber tersedia: ID asli; teks dan acceptance criteria; locator canonical; revisi/commit; PRD; komponen architecture dan ADR; entitas/atribut dictionary; entry validation register; evidence aktual; gap/konflik; status discovery. Relasi tidak boleh disimpulkan dari kemiripan nama saja. Tidak ada kode implementasi yang dibaca pada audit ini.

## Gap dan prioritas pemulihan

| Gap | Prioritas | Status | Evidence | Dampak | Kebutuhan untuk menutup gap |
|---|---|---|---|---|---|
| G01: checkout repository tidak tersedia | P0 | BLOCKED | E02–E08 | Branch, commit, remote, kode dan histori tidak diketahui | URL project dan akses baca; rekam ref/commit hasil pemeriksaan |
| G02: canonical 37 FR tidak tersedia | P0 | BLOCKED | E06, E07, E10 | Tidak dapat mengidentifikasi seluruh FR atau menilai coverage | Baca register canonical dengan revisi dan locator; rekonsiliasi jumlah 37 |
| G03: architecture S04-FS-05 tidak tersedia | P0 | BLOCKED | E06, E07 | Batas sistem dan pemetaan komponen tidak dapat dinilai | Sumber architecture dan ADR terkait yang dapat dibaca |
| G04: logical ERD S04-FS-05 tidak tersedia | P0 | BLOCKED | E06, E07 | Entitas, relasi, kardinalitas, dan kunci tidak dapat diperiksa | ERD canonical dan revisinya |
| G05: data dictionary S04-FS-05 tidak tersedia | P0 | BLOCKED | E06, E07 | Konsistensi atribut dan aturan data tidak dapat diperiksa | Dictionary canonical dan revisinya |
| G06: tiga percakapan historis tidak tersedia | P0 | BLOCKED | E10 | Keputusan dan konteks lama belum dapat direkonsiliasi | Isi/ekspor dan provenance tiga percakapan |
| G07: PRD dan ADR belum tersedia | P1 | NOT VERIFIED | E06, E07 | Justifikasi desain dan konsistensi scope belum dapat diperiksa | Baca dokumen serta bagian yang terkait setiap FR |
| G08: validation register dan evidence belum tersedia | P1 | NOT VERIFIED | E06, E07 | Status validasi dan acceptance tidak dapat dikonfirmasi | Register, hasil pengujian, tanggal, versi build/commit dan locator evidence |

Prioritas adalah urutan pemulihan evidence, bukan perubahan prioritas bisnis FR. Penanggung jawab dan tenggat belum ditetapkan. Tidak ada kesimpulan bahwa fitur gagal atau ADR tidak valid karena sumber belum tersedia.
