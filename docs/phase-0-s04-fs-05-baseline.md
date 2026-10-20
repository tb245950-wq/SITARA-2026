# SITARA S04-FS-05 — Baseline Recovery Register

Status keseluruhan: **BLOCKED**. Nama S04-FS-05 dan fokus tiga artefak berasal dari instruksi pengguna; isi, tipe identifier, cakupan, dan status canonical belum dibaca. Dokumen ini mencatat kebutuhan pemulihan dan pemeriksaan, bukan desain pengganti.

## Artefak prioritas

| Artefak | Status | Evidence tersedia | Pemeriksaan setelah sumber dibaca |
|---|---|---|---|
| Architecture | NOT VERIFIED | Tidak ada sumber lokal; discovery E06–E07 | Batas sistem, aktor, komponen, alur data, integrasi, trust boundaries, pemetaan FR, dan referensi ADR |
| Logical ERD | NOT VERIFIED | Tidak ada sumber lokal; discovery E06–E07 | Entitas, definisi bisnis, PK/FK atau identifier logis, kardinalitas, optionality, relasi dan konsistensi dengan FR |
| Data dictionary | NOT VERIFIED | Tidak ada sumber lokal; discovery E06–E07 | Entitas/atribut, definisi, tipe logis, required/nullability, domain/nilai, constraints, referensi, dan aturan bisnis |

## Pencatatan provenance yang diperlukan

Untuk setiap artefak, catat judul/ID asli, lokasi sumber, revisi atau commit, tanggal sumber, bagian/halaman/baris yang dibaca, status canonical sebagaimana tertulis, dan pihak yang menetapkannya bila tersedia. Informasi yang tidak tertulis tetap NOT VERIFIED.

Pemeriksaan lintas artefak dilakukan setelah sumber tersedia:

1. Tautkan FR canonical ke komponen dan alur pada architecture; catat kebutuhan tanpa pemetaan.
2. Tautkan entitas pada logical ERD ke dictionary; catat atribut, relasi, atau constraints yang berbeda.
3. Tautkan keputusan desain ke ADR yang benar-benar dibaca; catat konflik antarversi tanpa memilih status canonical baru.
4. Tautkan acceptance criteria ke validation register dan evidence dengan versi yang cocok.

## Syarat penyelesaian baseline recovery

- Ketiga artefak asli telah dibaca dan provenance dicatat.
- Pemetaan FR yang relevan bersumber dari register canonical yang telah dibaca.
- Konsistensi architecture, ERD dan dictionary diperiksa; gap dan konflik tercatat dengan locator.
- Tidak ada klaim verified tanpa sumber pendukung; gap yang belum terselesaikan tetap terbuka.

Belum ada architecture, entitas, atribut, ADR, atau keputusan teknis baru yang ditetapkan. Penyelesaian recovery tidak memberikan persetujuan untuk menjalankan Phase 1.
