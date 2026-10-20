# SITARA API foundation

Gunakan [README workspace](../README.md) untuk build, environment, tests dan operasi Compose. Tidak ada model domain. Migration framework Phase 2 terpisah dalam database/migrations/framework; gunakan guarded procedure pada README workspace. Endpoint foundation: GET /api/health. Folder app/Foundation berisi pemeriksaan dependency, bukan workflow klinis.

Phase 3: Sanctum session auth, Laravel Gates default deny, security audit; auth migrations terpisah dalam database/migrations/auth. Ikuti [prosedur keamanan](../docs/security/authentication.md). Group test auth hanya boleh memakai database disposable, bukan sitara_dev. Tidak ada registration publik, role klinis atau domain pasien.
