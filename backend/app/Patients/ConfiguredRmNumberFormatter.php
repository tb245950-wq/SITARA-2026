<?php

namespace App\Patients;

use RuntimeException;

final class ConfiguredRmNumberFormatter implements RmNumberFormatter
{
    public function format(int $sequence): string
    {
        $format = (string) config('patient_registration.rm_format', '');
        if (! config('patient_registration.rm_format_approved') || ! self::patternIsValid($format)) {
            throw new RuntimeException('Approved RM format is not configured.');
        }
        $number = str_replace('{sequence}', (string) $sequence, $format);
        if (strlen($number) > 30 || preg_match('/^[A-Za-z0-9]+(?:-[A-Za-z0-9]+){4}$/D', $number) !== 1) {
            throw new RuntimeException('Configured RM formatter produced an invalid number.');
        }

        return $number;
    }

    public static function patternIsValid(string $format): bool
    {
        if (substr_count($format, '{sequence}') !== 1 || strlen($format) > 30) {
            return false;
        }

        $segments = explode('-', $format);
        if (count($segments) !== 5) {
            return false;
        }

        foreach ($segments as $segment) {
            if ($segment !== '{sequence}' && preg_match('/^[A-Za-z0-9]+$/D', $segment) !== 1) {
                return false;
            }
        }

        return true;
    }
}
