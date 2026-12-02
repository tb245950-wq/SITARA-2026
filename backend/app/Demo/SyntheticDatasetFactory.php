<?php

namespace App\Demo;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Creates explicitly fictional, non-clinical preview records. The output is a
 * private fixture artifact and is never written to operational patient tables.
 */
final class SyntheticDatasetFactory
{
    private const NAMES = [
        'Ayu', 'Bima', 'Citra', 'Damar', 'Eka', 'Farah', 'Gilang', 'Hana', 'Intan', 'Jaya',
        'Kirana', 'Lintang', 'Made', 'Nadia', 'Oka', 'Putri', 'Raka', 'Sari', 'Tegar', 'Wulan',
    ];

    private const LAST_NAMES = [
        'Awan', 'Bening', 'Cakrawala', 'Dewata', 'Embun', 'Fajar', 'Gemilang', 'Harapan', 'Indah', 'Jelita',
        'Kelana', 'Lestari', 'Mentari', 'Nusantara', 'Purnama', 'Rembulan', 'Sejahtera', 'Utama', 'Wicaksana', 'Yudhistira',
    ];

    private const CATEGORIES = [
        ['code' => 'FORM-009', 'label' => 'Occupational therapy'],
        ['code' => 'FORM-010', 'label' => 'Behavior therapy'],
        ['code' => 'FORM-011', 'label' => 'Speech therapy'],
        ['code' => 'FORM-012', 'label' => 'Pedagogical assessment'],
        ['code' => 'FORM-003', 'label' => 'Child psychology'],
        ['code' => 'FORM-005', 'label' => 'Adult psychology'],
    ];

    private const STATUSES = ['DRAFT', 'COMPLETED', 'CANCELLED'];

    /** @return array<string, mixed> */
    public function generate(int $count, int $seed): array
    {
        if ($count < 1 || $count > 10000) {
            throw new InvalidArgumentException('Synthetic dataset count must be between 1 and 10000.');
        }

        $random = new Randomizer(new Mt19937($seed));
        $start = new DateTimeImmutable('2025-01-01 08:00:00', new DateTimeZone('Asia/Jakarta'));
        $patients = [];
        $scenarios = [];

        for ($index = 1; $index <= $count; $index++) {
            $number = str_pad((string) $index, 4, '0', STR_PAD_LEFT);
            $registered = $start->modify('+'.$random->getInt(0, 675).' days')
                ->modify('+'.$random->getInt(0, 11).' hours')
                ->modify('+'.$random->getInt(0, 59).' minutes');
            $age = $random->getInt(1, 65);
            $birthDate = $registered->modify('-'.$age.' years')->modify('-'.$random->getInt(0, 364).' days')->format('Y-m-d');
            $category = self::CATEGORIES[$random->getInt(0, count(self::CATEGORIES) - 1)];

            $patients[] = [
                'synthetic_id' => 'SYN-PAT-'.$number,
                'full_name' => self::NAMES[$random->getInt(0, count(self::NAMES) - 1)].' '.self::LAST_NAMES[$random->getInt(0, count(self::LAST_NAMES) - 1)].' '.$number,
                'age_at_registration' => $age,
                'birth_date' => $birthDate,
                'sex' => $random->getInt(0, 1) === 0 ? 'female' : 'male',
                'patient_category' => $age < 18 ? 'child' : 'adult',
                'address' => 'Alamat Fiktif Blok '.$random->getInt(1, 99).', Kota Contoh '.$random->getInt(1, 12),
                'email' => 'synthetic.'.$number.'@example.invalid',
                'phone_placeholder' => 'NOT-A-REAL-PHONE-'.$number,
                'registered_at' => $registered->format(DATE_ATOM),
                'registration_status' => ['PENDING_VERIFICATION', 'CONFIRMED', 'REJECTED'][$index % 3],
                'administrative_note' => 'Synthetic demo profile; fictional and not a real patient.',
            ];

            $scenarios[] = [
                'scenario_id' => 'SYN-SCN-'.$number,
                'synthetic_patient_id' => 'SYN-PAT-'.$number,
                'form_code' => $category['code'],
                'scenario_category' => $category['label'],
                'appointment_at' => $registered->modify('+'.$random->getInt(1, 30).' days')->format(DATE_ATOM),
                'practitioner_label' => 'Synthetic Practitioner '.$random->getInt(1, 8),
                'scenario_status' => self::STATUSES[$random->getInt(0, count(self::STATUSES) - 1)],
                'assessment_category' => $category['label'],
                'follow_up_scenario' => ['none', 'review-later', 'administrative-follow-up'][$random->getInt(0, 2)],
                'administrative_workflow_status' => ['queued', 'in-review', 'closed'][$index % 3],
                'note' => 'Scenario metadata only; no assessment, diagnosis, recommendation, appointment or clinical document exists.',
            ];
        }

        usort($patients, fn (array $left, array $right): int => strcmp($left['registered_at'], $right['registered_at']));
        usort($scenarios, fn (array $left, array $right): int => strcmp($left['appointment_at'], $right['appointment_at']));

        $registrationMonths = [];
        foreach ($patients as $patient) {
            $month = substr($patient['registered_at'], 0, 7);
            $registrationMonths[$month] = ($registrationMonths[$month] ?? 0) + 1;
        }
        ksort($registrationMonths);

        return [
            'dataset_type' => 'SITARA_SYNTHETIC_DEMO_FIXTURE',
            'schema_version' => 2,
            'seed' => $seed,
            'count' => $count,
            'storage_notice' => 'Fictional fixture only. Never import into operational patient, appointment, payment or clinical-document tables.',
            'official_rm_numbers' => false,
            'distribution_report' => [
                'registration_status' => self::counts(array_column($patients, 'registration_status')),
                'registration_month' => $registrationMonths,
                'scenario_form_code' => self::counts(array_column($scenarios, 'form_code')),
                'scenario_status' => self::counts(array_column($scenarios, 'scenario_status')),
                'assessment_category' => self::counts(array_column($scenarios, 'assessment_category')),
            ],
            'patients' => $patients,
            'examination_scenarios' => $scenarios,
        ];
    }

    /** @param list<string> $values
     * @return array<string, int>
     */
    private static function counts(array $values): array
    {
        $counts = array_count_values($values);
        ksort($counts);

        return $counts;
    }
}
