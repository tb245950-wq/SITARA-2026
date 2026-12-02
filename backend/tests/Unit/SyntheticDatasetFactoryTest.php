<?php

namespace Tests\Unit;

use App\Demo\SyntheticDatasetFactory;
use InvalidArgumentException;
use Tests\TestCase;

final class SyntheticDatasetFactoryTest extends TestCase
{
    public function test_generates_exact_deterministic_synthetic_profiles_and_nonclinical_scenarios(): void
    {
        $factory = new SyntheticDatasetFactory;
        $first = $factory->generate(1000, 20261107);
        $second = $factory->generate(1000, 20261107);

        self::assertSame('SITARA_SYNTHETIC_DEMO_FIXTURE', $first['dataset_type']);
        self::assertSame(1000, $first['count']);
        self::assertFalse($first['official_rm_numbers']);
        self::assertCount(1000, $first['patients']);
        self::assertCount(1000, $first['examination_scenarios']);
        self::assertSame($first, $second);
        self::assertCount(1000, array_unique(array_column($first['patients'], 'synthetic_id')));
        self::assertCount(1000, array_unique(array_column($first['patients'], 'email')));
        self::assertCount(1000, array_unique(array_column($first['examination_scenarios'], 'scenario_id')));
        self::assertCount(3, array_unique(array_column($first['patients'], 'registration_status')));
        self::assertGreaterThan(1, count(array_unique(array_column($first['examination_scenarios'], 'form_code'))));
        self::assertGreaterThan(1, count(array_unique(array_column($first['patients'], 'patient_category'))));
        self::assertGreaterThan(1, count($first['distribution_report']['registration_month']));
        $registrationTimestamps = array_column($first['patients'], 'registered_at');
        $sortedRegistrationTimestamps = $registrationTimestamps;
        sort($sortedRegistrationTimestamps);
        self::assertSame($sortedRegistrationTimestamps, $registrationTimestamps);
        self::assertLessThanOrEqual('2026-11-07', substr($registrationTimestamps[array_key_last($registrationTimestamps)], 0, 10));
        self::assertSame([], array_values(array_filter($first['patients'], fn (array $patient): bool => ! str_ends_with($patient['email'], '@example.invalid'))));
        self::assertSame([], array_values(array_filter($first['patients'], fn (array $patient): bool => ! str_starts_with($patient['phone_placeholder'], 'NOT-A-REAL-PHONE-'))));

        foreach ($first['examination_scenarios'] as $scenario) {
            self::assertStringContainsString('no assessment, diagnosis', $scenario['note']);
            self::assertContains($scenario['form_code'], ['FORM-003', 'FORM-005', 'FORM-009', 'FORM-010', 'FORM-011', 'FORM-012']);
        }
    }

    public function test_rejects_unsupported_dataset_sizes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SyntheticDatasetFactory)->generate(0, 42);
    }
}
