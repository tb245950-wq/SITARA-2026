# Logical ERD draft — framework foundation dan domain pending

Foundation teknis berasal dari Laravel 13.37.0 yang telah dibaca dan otorisasi Phase 2. Domain klinis/37 FR: NOT VERIFIED; jumlah entitas domain canonical terverifikasi tetap nol. Diagram bukan ERD klinis dan bukan verifikasi S04-FS-05 canonical.

```mermaid
erDiagram
    migrations {
        integer id PK
        varchar migration
        integer batch
    }
    failed_jobs {
        bigint id PK
        varchar uuid UK
        varchar connection
        varchar queue
        text payload
        text exception
        timestamp failed_at
    }
```

Kedua tabel framework independen, tanpa FK/relasi bisnis. migrations mencatat nama/batch eksekusi framework; failed_jobs menyimpan kegagalan queue. Relasi tidak ditambahkan hanya karena diagram memerlukan garis. TEMP tables pada integrity test tidak termasuk ERD aplikasi.

Sumber: migration path `backend/database/migrations/framework`, manifest `backend/database/framework-migrations.json`, vendor stub failed_jobs dan DatabaseMigrationRepository::createRepository. Provenance dan conventions: [IND-012](../adr/IND-012-database-foundation.md).

## Template domain — belum dapat diisi

| Entitas / definisi | ID dan key | Relasi / cardinality / optionality | FR + revisi + locator | Aturan lifecycle | Status |
|---|---|---|---|---|---|
| Belum diketahui; bukan nama entitas | Belum ditentukan | Belum dibaca | Tidak tersedia | Belum dibaca | NOT VERIFIED |

Setelah canonical tersedia, isi ID asli, definisi glossary, locator setiap relasi dan AC. Review konflik sebelum migration/model domain. Tidak ada tabel pasien, appointment, asesmen atau psikologi dalam desain ini.
