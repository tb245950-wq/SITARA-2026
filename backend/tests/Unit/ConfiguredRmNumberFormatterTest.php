<?php

namespace Tests\Unit;

use App\Patients\ConfiguredRmNumberFormatter;
use RuntimeException;
use Tests\TestCase;

final class ConfiguredRmNumberFormatterTest extends TestCase
{
    public function test_formats_five_valid_segments_using_an_approved_configured_pattern(): void
    {
        config(['patient_registration.rm_format_approved' => true,
            'patient_registration.rm_format' => 'SYN-A-001-{sequence}-DEMO']);

        self::assertSame('SYN-A-001-12506-DEMO', (new ConfiguredRmNumberFormatter)->format(12506));
    }

    public function test_rejects_invalid_segment_counts_and_unapproved_patterns(): void
    {
        $pattern = 'JMC-A-001-{sequence}-1126-extra';
        self::assertFalse(ConfiguredRmNumberFormatter::patternIsValid($pattern));
        config(['patient_registration.rm_format_approved' => true, 'patient_registration.rm_format' => $pattern]);
        try {
            (new ConfiguredRmNumberFormatter)->format(3);
            self::fail('Invalid segment count must be rejected.');
        } catch (RuntimeException) {
            self::assertTrue(true);
        }

        config(['patient_registration.rm_format_approved' => false,
            'patient_registration.rm_format' => 'SYN-A-001-{sequence}-DEMO']);
        $this->expectException(RuntimeException::class);
        (new ConfiguredRmNumberFormatter)->format(3);
    }
}
