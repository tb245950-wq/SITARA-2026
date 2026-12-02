# JMC Decision Recording & Workflow Sign-off Template

Tanggal: 2026-10-22. TASK 003 — paket DRAFT untuk validasi stakeholder, **bukan persetujuan klinis atau izin implementasi**. Tidak ada workshop/sign-off yang diklaim telah berlangsung.

## Rekaman keputusan — ulangi untuk setiap ID existing

| Field | Diisi stakeholder/notulis |
| --- | --- |
| Decision ID | JMC-DEC-__ (gunakan ID existing 01–17) |
| Pertanyaan dan fakta/sumber | ______ |
| Opsi dipertimbangkan, opsi ditolak dan alasan | ______ |
| Keputusan final / rationale | BELUM DIISI |
| Scope layanan/poli/role/field/transisi | ______ |
| Exception dan jalur eskalasi | ______ |
| Risiko operasional/security/privacy dan mitigasi | ______ |
| Nama/jabatan pengambil keputusan dan bukti mandat JMC | BELUM DITETAPKAN |
| Reviewer, dissent dan pihak yang belum dikonsultasi | ______ |
| Tanggal/waktu/timezone, berlaku mulai, review berikutnya | ______ |
| Dokumen/BPMN/rule/FR existing dan revisi/checksum terdampak | ______ |
| Bukti approval eksplisit (referensi akses-terbatas, tanggal, signer) | BELUM DITERIMA |
| Status | OPEN / PROPOSED / APPROVED / REJECTED — default OPEN |
| Owner tindak lanjut dan tenggat | ______ |
| Gate terdampak dan bukti acceptance yang masih diperlukan | ______ |

APPROVED membutuhkan keputusan eksplisit, signer bermandat, scope/revisi dan evidence yang dapat diverifikasi. Persetujuan diam-diam, timer, kehadiran rapat, atau ringkasan AI tidak memenuhi bukti approval klinis. REJECTED harus menyatakan apakah opsi tertentu atau proposal keseluruhan ditolak; pertanyaan belum terjawab tetap OPEN. Perubahan keputusan membuat versi baru dan impact review; jangan menimpa histori.

## Approval/sign-off baseline — belum ditandatangani

| Item | Isian |
| --- | --- |
| Baseline package/version/checksum/date | ______ |
| Tujuan sign-off | Validasi dokumen / persetujuan scope implementasi / UAT / production (pilih eksplisit) |
| Scope yang disetujui dan pengecualian | ______ |
| Decision IDs disetujui dan evidence masing-masing | ______ |
| Open decisions dan gate yang tetap tertutup | ______ |
| Form resmi, katalog dan field/access matrix versi | ______ |
| Pemilik klinis/operasional yang ditunjuk JMC, mandat, tanda tangan, tanggal | ______ |
| Pemilik privacy/rekam medis yang ditunjuk, mandat, tanda tangan, tanggal | ______ |
| IT/PM/QA review teknis, tanda tangan, tanggal | ______ |
| Authority final sesuai penunjukan JMC, bukti, tanggal berlaku | ______ |
| Pembatasan, masa berlaku dan kondisi revisi | ______ |

Nama peran di atas merupakan slot template; tidak menetapkan orang atau kewenangan formal. Sign-off dokumen tidak otomatis memberi izin implementasi, build Docker, deployment atau production data access. Persetujuan build Docker tetap harus diminta secara eksplisit kepada pengguna bila kelak diperlukan.

## Unresolved blockers setelah workshop

| ID | Bukti/keputusan yang kurang | Owner yang menyetujui penugasan | Due date | Gate tertutup | Follow-up evidence/status |
| --- | --- | --- | --- | --- | --- |
| JMC-DEC-__ | ______ | ______ | ______ | ______ | OPEN |

Sebelum workshop seluruh JMC-DEC-01–17 masih OPEN; template kosong ini bukan catatan rapat yang telah berlangsung. PM/QA mengusulkan pembaruan register TASK 002 dan traceability melalui perubahan yang direview kemudian; tidak mengubah canonical acceptance menjadi verified hanya karena sign-off proses.
