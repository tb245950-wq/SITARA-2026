# Logical ERD — draft pending canonical requirements

Status: NOT VERIFIED. Belum ada FR domain yang dibaca. Karena itu, jumlah entitas terverifikasi adalah nol; tidak ada relasi, identifier, kardinalitas, atau tabel klinis yang dapat ditetapkan secara sah dari sumber saat ini.

Dokumen ini adalah draft kontrak desain, bukan ERD domain lengkap atau spesifikasi migration. Stack PostgreSQL ditetapkan pengguna; skema fisik belum dibuat.

| Unsur desain | Nilai draft | Sumber yang diperlukan |
|---|---|---|
| Entitas dan definisi bisnis | Belum ditentukan | FR + glossary |
| Identifier dan uniqueness | Belum ditentukan | FR + data dictionary canonical |
| Relasi, cardinality, optionality | Belum ditentukan | FR + logical ERD canonical |
| Lifecycle, retensi, penghapusan | Belum ditentukan | Aturan terverifikasi dan keputusan terdokumentasi |
| Cakupan identitas/autentikasi | Teknologi Sanctum ditetapkan; model belum ditentukan | Keputusan teknis Phase 1/3 dan FR authorization |

Setelah sumber dibaca: catat provenance, ekstrak konsep, identifikasi relasi dan AC terkait, gambar Mermaid ERD, tautkan setiap entitas/relasi ke FR dan dictionary, lalu review konflik dan persetujuan. Tidak menggunakan konvensi Laravel sebagai pengganti requirement domain. Tidak ada migration dijalankan.
