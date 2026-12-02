<?php

namespace App\ClinicalForms;

/**
 * Source-controlled proposal inventory with links to the recovered source
 * copies and draft field schemas. Provenance records identify the reviewed
 * backup bytes; they do not establish a canonical JMC revision or approval.
 */
final class FormRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $provenance = self::provenance();
        $specs = [
            ['FORM-001', 'Preliminary Anak', 'Child preliminary form; detailed source fields unavailable.', 'child', 'intake', [], ['admin_klinik'], null, 'unresolved', '§4'],
            ['FORM-002', 'Data Pasien Baru Dewasa', 'New adult patient data form; detailed source fields unavailable.', 'adult', 'intake', [], ['admin_klinik'], null, 'unresolved', '§4'],
            ['FORM-003', 'Assessment Psikolog Anak', 'Child psychology assessment.', 'child', 'psychology', ['Identitas pasien (referensi)', 'Tanggal asesmen', 'Keluhan', 'Rekomendasi'], ['psikolog'], null, 'required', '§9'],
            ['FORM-004', 'Hasil Assessment Tumbuh Kembang Anak', 'Child development assessment result.', 'child', 'psychology', ['Kekuatan', 'Area perkembangan', 'Jenis rekomendasi', 'Detail rekomendasi', 'Catatan'], ['psikolog'], null, 'required', '§9'],
            ['FORM-005', 'Pemeriksaan Awal Psikologi Dewasa', 'Adult psychological examination.', 'adult', 'psychology', ['Identitas pasien (referensi)', 'Tanggal pemeriksaan', 'Keluhan fisik', 'Keluhan psikologis', 'Observasi', 'Fungsi psikologis', 'Tes pendukung', 'Gejala', 'Dinamika psikologis', 'Rencana intervensi', 'Intervensi', 'Prognosis', 'Narasi diagnosis'], ['psikolog'], null, 'required', '§9'],
            ['FORM-006', 'Rekam Psikologis Dewasa Lanjutan', 'Adult psychology follow-up.', 'adult', 'psychology', ['Tanggal', 'Masalah', 'Terapi/intervensi', 'Praktisi'], ['psikolog'], null, 'required', '§9'],
            ['FORM-007', 'ADHD Self Report Scale', 'External instrument reference only; no copyrighted questions or unapproved scoring.', 'adult', 'external_instrument', [], ['psikolog'], null, 'unresolved', '§9'],
            ['FORM-008', 'Asesmen Psikologis ADHD Dewasa', 'Adult ADHD interview.', 'adult', 'psychology', ['Keluhan utama', 'Riwayat keluarga dan sosial', 'Riwayat emosi', 'Riwayat terkait ADHD', 'Coping', 'Observasi', 'Catatan penutup', 'Persetujuan'], ['psikolog'], null, 'required', '§9'],
            ['FORM-009', 'Assessment Terapi Okupasi', 'Occupational therapy assessment; positive sensory indicators require domain-specific interpretation.', null, 'OT', ['Referensi pasien', 'Skrining perilaku', 'Motorik kasar', 'Motorik halus', 'Sensorik', 'Kognitif', 'Aktivitas sehari-hari', 'Bermain', 'Keterampilan motorik', 'Keterampilan proses', 'Interaksi sosial', 'Aset', 'Keterbatasan', 'Tujuan jangka panjang', 'Evaluasi', 'Rekomendasi'], ['terapis'], null, 'required', '§8'],
            ['FORM-010', 'Assessment Terapi Perilaku', 'Behavior therapy assessment.', null, 'BT', ['Referensi pasien', 'Tanggal asesmen', 'Kesiapan diri', 'Sosial-emosional', 'Komunikasi dan bahasa', 'Bermain dan minat', 'Kehidupan sehari-hari', 'Identifikasi perilaku', 'Frekuensi', 'Durasi', 'Lokasi', 'Pemicu', 'Evaluasi', 'Rekomendasi'], ['terapis'], null, 'required', '§8'],
            ['FORM-011', 'Assessment Terapi Wicara', 'Speech therapy assessment.', null, 'ST', ['Referensi pasien', 'Tanggal asesmen', 'Bahasa dominan', 'Interaksi', 'Ekspresi', 'Kosakata', 'Mengikuti instruksi', 'Makan', 'Observasi oral-fasial', 'Riwayat kejang', 'Artikulasi', 'Bermain', 'Kesimpulan', 'Rekomendasi'], ['terapis'], null, 'required', '§8'],
            ['FORM-012', 'Assessment Pedagogik', 'Pedagogical assessment.', null, 'PT', ['Referensi pasien', 'Referensi rekam medis', 'Tanggal asesmen', 'Kelas sekolah', 'Catatan diagnosis', 'Bahasa', 'Motorik halus/menulis', 'Matematika', 'Perilaku'], ['terapis'], null, 'unresolved', '§8'],
            ['FORM-013', 'Laporan Terapi Harian', 'Daily therapy report; appointment and attendance requirements remain pending business decisions.', null, 'therapy', ['Pasien', 'Tanggal sesi', 'Kode terapi', 'Laporan terapi', 'Terapis'], ['terapis'], null, 'required', '§8'],
            ['FORM-014', 'Evaluasi Terapi Okupasi', 'Occupational therapy evaluation; each domain records initial and final ability.', null, 'OT', ['Nomor evaluasi', 'Periode evaluasi', 'Frekuensi terapi', 'Progres perilaku', 'Progres motorik kasar', 'Progres motorik halus', 'Progres sensorik', 'Progres kognitif', 'Progres keterampilan motorik/proses', 'Progres interaksi sosial', 'Rekomendasi'], ['terapis'], null, 'required', '§8'],
            ['FORM-015', 'Evaluasi Wicara dan Perilaku', 'Blocked until the correct speech and behavior evaluation templates are approved.', null, 'ST/BT', [], ['terapis'], null, 'unresolved', '§8'],
            ['FORM-016', 'Evaluasi Pedagogik', 'Pedagogical evaluation.', null, 'PT', ['Periode evaluasi', 'Tujuan terapi', 'Aspek yang dievaluasi', 'Kesimpulan', 'Rekomendasi tindak lanjut'], ['terapis'], null, 'required', '§8'],
            ['FORM-017A', 'Tes Artikulasi', 'External instrument reference and authorized attachment only; no reproduced instrument content.', null, 'external_instrument', [], [], null, 'unresolved', '§9'],
            ['FORM-017B', 'Evaluasi Kemampuan Bahasa', 'External instrument reference and authorized attachment only; no reproduced instrument content.', null, 'external_instrument', [], [], null, 'unresolved', '§9'],
        ];

        $registry = [];
        foreach ($specs as [$code, $name, $description, $patient, $service, $sections, $roles, $appointment, $signature, $source]) {
            $sourceInfo = $provenance[$code];
            $registry[$code] = [
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'patient_category' => $patient,
                'service_category' => $service,
                'sections' => $sections,
                'version' => '0.1-proposal',
                'status' => $code === 'FORM-015' ? 'blocked' : 'proposed',
                'allowed_roles' => $roles,
                'required_appointment_context' => $appointment,
                'signature_requirement' => $signature,
                'field_schema' => [],
                'validation_schema' => [],
                'source_reference' => $sourceInfo['source_reference'],
                'source_sha256' => $sourceInfo['source_sha256'],
                'source_revision_status' => 'backup copy; canonical JMC revision and approval unverified',
                'draft_schema_reference' => $sourceInfo['draft_schema_reference'],
                'draft_schema_sha256' => $sourceInfo['draft_schema_sha256'],
                'draft_schema_status' => 'DRAFT / NOT CLINICALLY APPROVED',
                'mapping_status' => $code === 'FORM-015' ? 'blocked' : 'candidate',
                'approval_status' => 'unapproved',
            ];
        }

        return $registry;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $code): ?array
    {
        return self::all()[$code] ?? null;
    }

    /** @return array<string, array{source_reference: string, source_sha256: string, draft_schema_reference: string, draft_schema_sha256: string}> */
    private static function provenance(): array
    {
        return [
            'FORM-001' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Anak/Assessment + Konsultasi Psikologi Anak/FORM PRELIMENTARY.pdf', 'source_sha256' => 'fa07c9b8c8649504a8b542fc3f6149be827643b281e31ae2af5cae6a7b6063a7', 'draft_schema_reference' => 'docs/mapping/schemas/form-001.schema.json', 'draft_schema_sha256' => '0aa44212401fd95227327b3a4e78c4c812fe7146994030f192101a1c06692087'],
            'FORM-002' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Dewasa/Konsultasi Psikologi Dewasa/Form Biodata Pasien Baru Psikolog Dewasa.docx', 'source_sha256' => '28c3fdb34eb07a0b14316253499ab29170c0c11a23c18e98d9b9b206da9e1c37', 'draft_schema_reference' => 'docs/mapping/schemas/form-002.schema.json', 'draft_schema_sha256' => '59992c8794a77138a8aae9eb4e1b1b25c3bbf808bd0efd2e796a8d31bd161260'],
            'FORM-003' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Anak/Assessment + Konsultasi Psikologi Anak/Form Assessment Psikolog Anak.docx', 'source_sha256' => 'a388339410f4f13cdc952fb7f0bd29c281903e9d1162d2c2dc9a1023944d8c5b', 'draft_schema_reference' => 'docs/mapping/schemas/form-003.schema.json', 'draft_schema_sha256' => 'da24bb0e55f729c366b2b319588c86a09673b6d555276cc83b5c2517cca94b4a'],
            'FORM-004' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Anak/Assessment + Konsultasi Psikologi Anak/Form Hasil Assessment Psikolog Anak.docx', 'source_sha256' => '11d274d53f431dacb727ddf5aedff72b3968918aa13480f7f5d7ac3c5c493af3', 'draft_schema_reference' => 'docs/mapping/schemas/form-004.schema.json', 'draft_schema_sha256' => '6f98aec8ebe950c2d26fae2bce70d20e74ea9de37411f688e25379563990e6dd'],
            'FORM-005' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Dewasa/Konsultasi Psikologi Dewasa/Form Pemeriksaan Awal Psikolog Dewasa.docx', 'source_sha256' => '4d28a4a9ed0c4fc102782ad4be060280e80499a15a834f2cae00f3ed6985a9e6', 'draft_schema_reference' => 'docs/mapping/schemas/form-005.schema.json', 'draft_schema_sha256' => '984f8bdef3b0c4053007af7eb5c1aebfd8cb86f2aa3bc5b4cf2e46e09cdd96e3'],
            'FORM-006' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Dewasa/Konsultasi Psikologi Dewasa/Lanjutan Konsultasi Psikolog Dewasa.docx', 'source_sha256' => 'cebc0fbe5051270f979a5bc50c8313e2860cd0568582b8da3376c4200a0eaf5f', 'draft_schema_reference' => 'docs/mapping/schemas/form-006.schema.json', 'draft_schema_sha256' => '21f2219262f72cc86bd9b1b0dba801bb5563f7308835d3fd58856444a1a6d101'],
            'FORM-007' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Dewasa/Tes ADHD Psikolog Dewasa/ADHD SCALE (1).pdf', 'source_sha256' => 'fe2104b3f9944052562f7d69278b712a18ebbf14a39a3caee65e37d715f9ffc6', 'draft_schema_reference' => 'docs/mapping/schemas/form-007.schema.json', 'draft_schema_sha256' => '77e009d15df6af7bc2e4922bd30331b07588412abd692e77ad018b428d3bf7a0'],
            'FORM-008' => ['source_reference' => 'docs/references/jmc/originals/Psikolog Dewasa/Tes ADHD Psikolog Dewasa/FORM ASESMEN PSIKOLOGIS ADHD DEWASA.docx', 'source_sha256' => '63c820cdd7047aa2885cea1eadf6681393ae591ba83bf1ef2787e341b9c33194', 'draft_schema_reference' => 'docs/mapping/schemas/form-008.schema.json', 'draft_schema_sha256' => '75f1b423c7acdb0586b6d5c08a6a9b3f15ed46bbb07268f42c908478ca706f25'],
            'FORM-009' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Okupasi/FORM ASESSMENT TERAPI OKUPASI.docx', 'source_sha256' => '416a95090e652765d2b9419acb5ba54296bb4ba9f5ee8803fe807d53aa8e7412', 'draft_schema_reference' => 'docs/mapping/schemas/form-009.schema.json', 'draft_schema_sha256' => 'd2285431c95581d8ef7fb635c7a895cab84e362a96757c99f2a8f2cafb18e7b6'],
            'FORM-010' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Perilaku/1. FORM ASESSMENT TERAPI PERILAKU.docx', 'source_sha256' => 'edbe86abb564cd2e343e1050fe2c83631e1b60fec9503fea8ce7937adb751314', 'draft_schema_reference' => 'docs/mapping/schemas/form-010.schema.json', 'draft_schema_sha256' => 'b5e2227853abad6702a68a485b0049834140c4a57c16df69d580cf4d4b5e534c'],
            'FORM-011' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Wicara/(NEW) FORM ASSESSMENT TERAPI WICARA.docx', 'source_sha256' => 'dd1976ccf4cdcbb600e6cf63733853fad3a719abcb0a70393e87e531eb302d40', 'draft_schema_reference' => 'docs/mapping/schemas/form-011.schema.json', 'draft_schema_sha256' => '436a2637c38a2b9910effcd89c3757c599ebc48c88ca25ce73fec5b1ef60e5c2'],
            'FORM-012' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Pedagogik/Format Assessment Pedagogik.docx', 'source_sha256' => 'b577e18d41ff9238f9837950ff2822b83386c1c95d6199eaaa6494be6309220b', 'draft_schema_reference' => 'docs/mapping/schemas/form-012.schema.json', 'draft_schema_sha256' => '0bf9c62645e57f17e3b94e59f20d46b43e00e5a57bb47a505a24728a160eb417'],
            'FORM-013' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Okupasi/Laporan Terapi Harian.pdf', 'source_sha256' => 'e05a57232b03732de8dc08a2e66df9fd695f3e9955791b7ab2b7bc122b8385ea', 'draft_schema_reference' => 'docs/mapping/schemas/form-013.schema.json', 'draft_schema_sha256' => 'd3f2f50a0a0d6a8adf9f03bd120d77067bd401f3a53455fb3c957c334202996a'],
            'FORM-014' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Okupasi/Form Evaluasi Terapi.docx', 'source_sha256' => '80c98da1a831a7864201b9535840da9b45a7805e5cfeb46d57fac0fb60021992', 'draft_schema_reference' => 'docs/mapping/schemas/form-014.schema.json', 'draft_schema_sha256' => 'f0190eb7bdd8145437ec1ce0cf5d91373b317206ca8f5fa8e184c239907ff848'],
            'FORM-015' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Wicara/Form Evaluasi Terapi.docx', 'source_sha256' => '80c98da1a831a7864201b9535840da9b45a7805e5cfeb46d57fac0fb60021992', 'draft_schema_reference' => 'docs/mapping/schemas/form-015.schema.json', 'draft_schema_sha256' => '0b855d938541071fc93940f875791e89ca399f7c4e92c34c2e4d1145fc2742fa'],
            'FORM-016' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Pedagogik/Format Evaluasi Pedagogik.docx', 'source_sha256' => '2f75fd8f69a0261485568c61a0de655ee24e7821c7b97bf7915bbc0e0f938dd2', 'draft_schema_reference' => 'docs/mapping/schemas/form-016.schema.json', 'draft_schema_sha256' => '6f0115facb35cd4179d282b3184362191fb7c7ebda2644805f951f4e0c836c46'],
            'FORM-017A' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Wicara/Form Tes Artikulasi.docx', 'source_sha256' => '18240feb8ebc8fe6ffb2bf68185d69b5bc8db926de7d8d49bf75f5cb714dd691', 'draft_schema_reference' => 'docs/mapping/schemas/form-017a.schema.json', 'draft_schema_sha256' => '19f58c4d58d33d600721f89040c7154a4ab55a7e444c1a155f1868a3ad1da869'],
            'FORM-017B' => ['source_reference' => 'docs/references/jmc/originals/Terapi/Okupasi & Wicara/Wicara/form evaluasi bahasa.pdf', 'source_sha256' => 'fa87030b1c4323689c1a73e72fd543d730606f654db0509911a74b2f4a0fb290', 'draft_schema_reference' => 'docs/mapping/schemas/form-017b.schema.json', 'draft_schema_sha256' => '037d0d98466aa83d7e4ad042a50bc1260dc7cb67b6282b0afedb4ecd8dcaef62'],
        ];

        return $provenance;
    }

    /** @param array<string, mixed> $entry */
    public static function isActivatable(array $entry): bool
    {
        return ($entry['status'] ?? null) === 'active'
            && ($entry['approval_status'] ?? null) === 'approved'
            && self::resolvedMetadata($entry)
            && is_string($entry['version'] ?? null)
            && $entry['version'] !== ''
            && is_array($entry['field_schema'] ?? null)
            && FormSchemaValidator::isValidSchema($entry['field_schema'])
            && self::sectionsMatchSchema($entry)
            && is_array($entry['validation_schema'] ?? null)
            && $entry['validation_schema'] !== [];
    }

    /** @param array<string, mixed> $entry */
    private static function resolvedMetadata(array $entry): bool
    {
        foreach (['code', 'name', 'description', 'service_category', 'source_reference'] as $key) {
            if (! is_string($entry[$key] ?? null) || trim($entry[$key]) === '') {
                return false;
            }
        }
        if (! in_array($entry['patient_category'] ?? null, ['child', 'adult', 'any'], true)) {
            return false;
        }
        if (! is_array($entry['allowed_roles'] ?? null) || $entry['allowed_roles'] === []) {
            return false;
        }
        foreach ($entry['allowed_roles'] as $role) {
            if (! is_string($role) || trim($role) === '') {
                return false;
            }
        }

        return is_bool($entry['required_appointment_context'] ?? null)
            && in_array($entry['signature_requirement'] ?? null, ['required', 'optional', 'none'], true);
    }

    /** @param array<string, mixed> $entry */
    private static function sectionsMatchSchema(array $entry): bool
    {
        $sections = $entry['sections'] ?? null;
        if (! is_array($sections) || $sections === []
            || array_filter($sections, fn ($section): bool => ! is_string($section) || trim($section) === '') !== []) {
            return false;
        }

        return FormSchemaValidator::schemaMatchesSections($entry['field_schema'], $sections);
    }
}
