<?php

namespace App\Patients;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class PatientIntakeFormRegistry
{
    private const FORMS = [
        'FORM-001' => [
            'title' => 'Preliminary Anak',
            'source' => 'docs/references/jmc/originals/Psikolog Anak/Assessment + Konsultasi Psikologi Anak/FORM PRELIMENTARY.pdf',
            'sha256' => 'fa07c9b8c8649504a8b542fc3f6149be827643b281e31ae2af5cae6a7b6063a7',
            'approval_status' => 'SOURCE VERIFIED; FORM APPROVAL NOT VERIFIED',
            'fields' => [
                ['key' => 'child_full_name', 'label' => 'Nama Lengkap (ditulis jelas menggunakan huruf kapital)', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'patient_name'],
                ['key' => 'child_preferred_name', 'label' => 'Nama Panggilan', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'preferred_name'],
                ['key' => 'child_sex', 'label' => 'Jenis Kelamin', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'sex'],
                ['key' => 'child_birth_place_date', 'label' => 'Tempat dan Tanggal Lahir', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'birth_place_date'],
                ['key' => 'child_religion', 'label' => 'Agama', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'religion'],
                ['key' => 'child_nationality', 'label' => 'Warga Negara', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'nationality'],
                ['key' => 'child_last_education', 'label' => 'Pendidikan Terakhir', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'education'],
                ['key' => 'child_address', 'label' => 'Alamat Tempat Tinggal (saat ini)', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header', 'maps_to' => 'address'],
                ['key' => 'closest_contact_name', 'label' => 'Nama lengkap & Pihak terdekat', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header'],
                ['key' => 'closest_contact_phone', 'label' => 'Nomor Telp/HP Pihak terdekat', 'source' => 'PDF p.1; A. DATA DIRI ANAK / header'],
            ],
            'excluded' => [
                'child_identity_number' => 'Sensitive identifier collection remains blocked by the source mapping privacy review.',
                'rm_number' => 'No. RM is assigned only after authorized confirmation.',
                'sections_after_identity' => 'The remaining Preliminary form contains clinical/family assessment content outside this administrative intake workflow.',
            ],
        ],
        'FORM-002' => [
            'title' => 'Data Pasien Baru Dewasa',
            'source' => 'docs/references/jmc/originals/Psikolog Dewasa/Konsultasi Psikologi Dewasa/Form Biodata Pasien Baru Psikolog Dewasa.docx',
            'sha256' => '28c3fdb34eb07a0b14316253499ab29170c0c11a23c18e98d9b9b206da9e1c37',
            'approval_status' => 'SOURCE VERIFIED; FORM APPROVAL NOT VERIFIED',
            'fields' => [
                ['key' => 'patient_name', 'label' => 'Nama', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'patient_name'],
                ['key' => 'birth_place_date', 'label' => 'Tempat & Tanggal Lahir', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'birth_place_date'],
                ['key' => 'sex', 'label' => 'Jenis Kelamin', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'sex', 'options' => ['L', 'P']],
                ['key' => 'religion', 'label' => 'Agama', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'religion'],
                ['key' => 'education', 'label' => 'Pendidikan', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'education', 'options' => ['SD', 'SMP', 'SMA', 'S1', 'S2', 'S3']],
                ['key' => 'occupation', 'label' => 'Pekerjaan', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'occupation'],
                ['key' => 'address', 'label' => 'Alamat Lengkap', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'address'],
                ['key' => 'phone', 'label' => 'No. Telp / Hp', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'phone'],
                ['key' => 'marital_status', 'label' => 'Status Pernikahan', 'source' => 'Form; Identitas Pribadi Pasien', 'maps_to' => 'marital_status'],
                ['key' => 'guardian_name', 'label' => 'Nama (Orang Tua / Penanggung Jawab)', 'source' => 'Form; Identitas Orang Tua / Penanggung Jawab'],
                ['key' => 'guardian_birth_place_date', 'label' => 'Tempat & Tanggal Lahir (Orang Tua / Penanggung Jawab)', 'source' => 'Form; Identitas Orang Tua / Penanggung Jawab'],
                ['key' => 'guardian_address', 'label' => 'Alamat Lengkap (Orang Tua / Penanggung Jawab)', 'source' => 'Form; Identitas Orang Tua / Penanggung Jawab'],
                ['key' => 'guardian_phone', 'label' => 'No. Telp / Hp (Orang Tua / Penanggung Jawab)', 'source' => 'Form; Identitas Orang Tua / Penanggung Jawab'],
                ['key' => 'guardian_relationship', 'label' => 'Hubungan Dengan Pasien', 'source' => 'Form; Identitas Orang Tua / Penanggung Jawab'],
            ],
            'excluded' => [
                'identity_number' => 'Sensitive identity-number collection remains blocked pending JMC identity/privacy approval.',
                'rm_number' => 'No. RM is assigned only after authorized confirmation.',
                'payment_and_signature_fields' => 'Payment operations and authenticated signature/consent rules are outside this intake scope.',
            ],
        ],
    ];

    public function all(): array
    {
        return array_map(fn (array $form, string $code) => $this->present($code, $form), self::FORMS, array_keys(self::FORMS));
    }

    public function definition(string $code): array
    {
        abort_unless(isset(self::FORMS[$code]), 422, 'Unsupported patient intake form.');

        return self::FORMS[$code];
    }

    public function present(string $code, ?array $form = null): array
    {
        $form ??= $this->definition($code);

        return ['code' => $code, 'title' => $form['title'], 'source' => $form['source'], 'source_sha256' => $form['sha256'],
            'approval_status' => $form['approval_status'], 'required_fields' => [], 'fields' => array_map(fn (array $field) => $field + ['type' => 'text', 'required' => false, 'max_length' => 255], $form['fields']),
            'excluded' => $form['excluded']];
    }

    public function validateAnswers(string $code, array $answers): array
    {
        $form = $this->definition($code);
        $fields = collect($form['fields'])->keyBy('key');
        abort_if(array_diff(array_keys($answers), $fields->keys()->all()) !== [], 422, 'The submission contains fields outside the intake form.');
        $rules = [];
        foreach ($fields as $key => $field) {
            $rule = ['sometimes', 'nullable', 'string', 'max:255'];
            if (isset($field['options'])) {
                $rule[] = Rule::in($field['options']);
            }
            $rules['answers.'.$key] = $rule;
        }
        $validated = Validator::make(['answers' => $answers], $rules)->validate()['answers'] ?? [];

        return collect($validated)->map(fn ($value) => is_string($value) ? trim($value) : $value)->map(fn ($value) => $value === '' ? null : $value)->all();
    }

    public function identityProjection(string $code, array $answers): array
    {
        $fields = collect($this->definition($code)['fields'])->keyBy('key');
        $identity = [];
        foreach ($answers as $key => $value) {
            $target = $fields[$key]['maps_to'] ?? null;
            if ($target !== null && $value !== null) {
                $identity[$target] = $value;
            }
        }

        return $identity;
    }
}
