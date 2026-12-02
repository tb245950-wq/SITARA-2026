# JMC Proposed RBAC Matrix

Tanggal: 2026-10-22. TASK 003 — paket DRAFT untuk validasi stakeholder, **bukan persetujuan klinis atau izin implementasi**. Tidak ada workshop/sign-off yang diklaim telah berlangsung.

Semua sel adalah **PROPOSED** atau **BLOCKED**, bukan permission aktif. Default deny sampai kebijakan dan implementasi server-side disahkan. Akun/demo workspace tidak membuktikan profesi, assignment atau authority. Pasien/wali tidak diberi akun pada scope ini.

Kode: **P-M = PROPOSED** metadata administratif minimum; **P-C = PROPOSED** isi klinis milik profesional yang memenuhi kualifikasi dan assignment pada enrollment terkait; **P-R = PROPOSED** pilihan manual Admin setelah gate routing terpenuhi; **P-S = PROPOSED** penjadwalan poli tujuan dari referral approved; **P-T = PROPOSED** log teknis tersanitasi; **P-D = PROPOSED DENY**; **B = BLOCKED** menunggu kebijakan, tetap deny. P-C tidak memberi hak lintas poli atau otomatis signing. P-M pada Preliminary review hanya status lengkap/versi, bukan membaca jawaban klinis; Admin masih B untuk isi yang diperlukan routing sampai DEC-03.

| Aksi | Admin | Psikolog | Okupasi | Wicara | Pedagogik | Perilaku | Decision dependencies (JMC-DEC-) |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Registrasi pasien | P-M | P-D | P-D | P-D | P-D | P-D | 04/03/13 |
| Preliminary create | P-M | P-D | P-D | P-D | P-D | P-D | 02/04 |
| Preliminary edit/koreksi | B | B | B | B | B | B | 02/04/06 |
| Preliminary review | B | B | B | B | B | B | 03/13 |
| Routing layanan pertama | P-R | P-D | P-D | P-D | P-D | P-D | 03/05/14 |
| Assessment create | P-D | P-C | P-C | P-C | B | B | 03/05/06 |
| Assessment finalize/sign/amend | P-D | B | B | B | B | B | 05/06/13 |
| Referral submit | P-D | P-C | P-C | P-C | B | B | 01/03/06/12/15 |
| Referral approve/reject | P-D | P-D | P-D | P-D | P-D | P-D | 01/06/12 |
| Approved referral view | P-M | P-C | P-C | P-C | B | B | 03/10/16 |
| Schedule additional service | P-D | P-D | P-D | P-D | P-D | P-D | 07/08/09/16 |
| Schedule adjustment/cancel | B | P-D | P-D | P-D | P-D | P-D | 07/08/16 |
| Clinical history view | B | B | B | B | B | B | 03/13 |
| Clinical audit log view | P-D | B | B | B | B | B | 03/13/17 |
| Technical audit log view | P-D | P-D | P-D | P-D | P-D | P-D | 03/13/17 |

| Aksi | Kepala Poli | Scheduler tujuan | System Administrator | Decision dependencies (JMC-DEC-) |
| --- | --- | --- | --- | --- |
| Registrasi pasien | P-D | P-D | P-D | 04/03/13 |
| Preliminary create | P-D | P-D | P-D | 02/04 |
| Preliminary edit/koreksi | P-D | P-D | P-D | 02/04/06 |
| Preliminary review | B | P-M | P-D | 03/13 |
| Routing layanan pertama | B | P-D | P-D | 03/05/14 |
| Assessment create | P-D | P-D | P-D | 03/05/06 |
| Assessment finalize/sign/amend | P-D | P-D | P-D | 05/06/13 |
| Referral submit | P-D | P-D | P-D | 01/03/06/12/15 |
| Referral approve/reject | B | P-D | P-D | 01/06/12 |
| Approved referral view | B | P-M | P-D | 03/10/16 |
| Schedule additional service | P-D | P-S | P-D | 07/08/09/16 |
| Schedule adjustment/cancel | B | B | P-D | 07/08/16 |
| Clinical history view | B | P-D | P-D | 03/13 |
| Clinical audit log view | B | P-D | P-D | 03/13/17 |
| Technical audit log view | P-D | P-D | P-T | 03/13/17 |

## Scope dan batas data

- Metadata administratif: identitas minimum, kontak yang sah, status completeness, tujuan layanan, tanggal/slot, status referral dan assignment. Identitas tetap sensitif; bukan akses publik. Narasi, diagnosis, skor, lampiran dan alasan klinis dikecualikan dari P-M.
- Admin routing memerlukan subset Preliminary/riwayat yang disahkan DEC-03/14. P-R tidak dapat dijalankan bila akses pendukung atau jalur eskalasi belum disahkan. Admin tidak memfinalisasi clinical content.
- P-C untuk Psikolog/Okupasi/Wicara hanya calon desain owner/assignment; bukti kualifikasi, form, consent dan scope pasien tetap wajib. Pedagogik/Perilaku B pada aksi klinis sampai profesi dan instrument authority terverifikasi DEC-05/06, tanpa menganggap label staf adalah lisensi klinis.
- Kepala Poli hanya dapat meninjau kasus referral/evidence yang diotorisasi; tidak otomatis seluruh chart pasien. Approve/reject B sampai asal/tujuan/delegasi dan self-approval diputuskan. Jika Kepala Poli juga praktisi, peran terpisah harus memenuhi assignment dan aturan konflik kepentingan.
- Scheduler hanya metadata referral approved dan resource poli yang ditugaskan; clinical findings tidak diberikan. Hak menawarkan/konfirmasi tetap bergantung DEC-16; perubahan jadwal lama B sampai DEC-07.
- System Administrator mengelola infrastruktur dan log teknis tersanitasi, tanpa akses bisnis ke chart, export, approval atau jadwal. Kemampuan root/database bukan izin klinis. Break-glass, bila JMC menghendaki, memerlukan kebijakan tersendiri, persetujuan eksplisit, batas waktu dan audit; belum tersedia.
- Notifikasi berisi minimum metadata/link dengan authorization ulang. Signed/amended records tidak ditimpa; akses tiap attachment, export, pencarian, timeline dan API memerlukan object/field/poli/assignment checks yang sama. Retensi audit klinis menunggu DEC-13; log teknis tidak boleh memuat isi form.

## Kriteria validasi RBAC yang diusulkan

Review contoh role/action/resource/state/field dan expected allow/deny dengan data sintetis. Buktikan deny lintas pasien/poli tanpa assignment, URL langsung/ID manipulasi, pembacaan lampiran, stale approval, scheduler membuka assessment, dan SysAdmin membuka riwayat. Uji delegasi kedaluwarsa dan author menyetujui referral sendiri sesuai keputusan formal. Ini acceptance proposal; tidak ada test aplikasi dijalankan TASK 003. R01.2/R07.3 mendukung, bukan bukti clinical policies sudah terimplementasi.
