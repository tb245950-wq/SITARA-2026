<?php

namespace Tests\Unit;

use App\Patients\PatientIntakeFormRegistry;
use App\Patients\SyntheticRegistrationFactory;
use Tests\TestCase;

final class SyntheticRegistrationFactoryTest extends TestCase
{
    private function profile(int $age, string $status): array
    {
        return [
            'synthetic_id' => 'SYN-PAT-0001', 'age_at_registration' => $age,
            'full_name' => 'Contoh Sintetis 0001', 'birth_date' => '2000-01-02',
            'sex' => 'female', 'address' => 'Alamat Fiktif Blok 1, Kota Contoh 2',
            'registered_at' => '2026-04-01T09:15:00+07:00', 'registration_status' => $status,
        ];
    }

    public function test_child_profile_maps_only_to_source_supported_intake_fields(): void
    {
        $record = (new SyntheticRegistrationFactory)->make($this->profile(7, 'PENDING_VERIFICATION'));
        $registry = new PatientIntakeFormRegistry;
        $answers = $registry->validateAnswers($record['form_code'], $record['answers']);

        self::assertSame('FORM-001', $record['form_code']);
        self::assertSame('PENDING_VERIFICATION', $record['status']);
        self::assertEqualsCanonicalizing(['patient_name', 'sex', 'birth_place_date', 'address'], array_keys($registry->identityProjection($record['form_code'], $answers)));
        self::assertSame('P', $record['answers']['child_sex']);
    }

    public function test_adult_profile_maps_to_adult_intake_and_rejected_status_is_preserved(): void
    {
        $record = (new SyntheticRegistrationFactory)->make($this->profile(42, 'REJECTED'));
        $answers = (new PatientIntakeFormRegistry)->validateAnswers($record['form_code'], $record['answers']);

        self::assertSame('FORM-002', $record['form_code']);
        self::assertSame('REJECTED', $record['status']);
        self::assertSame('P', $answers['sex']);
        self::assertArrayNotHasKey('rm_number', $record['answers']);
    }

    public function test_synthetic_confirmed_status_stays_pending_while_rm_gate_is_closed(): void
    {
        $record = (new SyntheticRegistrationFactory)->make($this->profile(32, 'CONFIRMED'));

        self::assertSame('PENDING_VERIFICATION', $record['status']);
    }
}
