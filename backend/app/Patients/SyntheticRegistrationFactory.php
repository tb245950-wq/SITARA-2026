<?php

namespace App\Patients;

use DateTimeImmutable;
use InvalidArgumentException;

final class SyntheticRegistrationFactory
{
    /** @param array<string, mixed> $profile
     * @return array{form_code: string, status: string, answers: array<string, string>, created_at: string}
     */
    public function make(array $profile): array
    {
        if (! str_starts_with((string) ($profile['synthetic_id'] ?? ''), 'SYN-PAT-')
            || ! is_int($profile['age_at_registration'] ?? null)
            || ! is_string($profile['full_name'] ?? null)
            || ! is_string($profile['birth_date'] ?? null)
            || ! is_string($profile['sex'] ?? null)
            || ! is_string($profile['address'] ?? null)
            || ! is_string($profile['registered_at'] ?? null)) {
            throw new InvalidArgumentException('Profile is not a supported synthetic patient fixture.');
        }

        try {
            $createdAt = new DateTimeImmutable($profile['registered_at']);
            $birthDate = new DateTimeImmutable($profile['birth_date']);
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException('Synthetic patient fixture has an invalid date.', previous: $exception);
        }

        if (! in_array($profile['sex'], ['female', 'male'], true)) {
            throw new InvalidArgumentException('Synthetic patient fixture has an unsupported sex value.');
        }

        $city = preg_match('/(Kota Contoh \d+)/', $profile['address'], $match) === 1 ? $match[1] : 'Kota Contoh';
        $birthPlaceAndDate = $city.', '.$birthDate->format('Y-m-d');
        $isChild = $profile['age_at_registration'] < 18;
        $formCode = $isChild ? 'FORM-001' : 'FORM-002';
        $answers = $isChild ? [
            'child_full_name' => $profile['full_name'],
            'child_sex' => $profile['sex'] === 'female' ? 'P' : 'L',
            'child_birth_place_date' => $birthPlaceAndDate,
            'child_address' => $profile['address'],
        ] : [
            'patient_name' => $profile['full_name'],
            'birth_place_date' => $birthPlaceAndDate,
            'sex' => $profile['sex'] === 'female' ? 'P' : 'L',
            'address' => $profile['address'],
        ];

        return [
            'form_code' => $formCode,
            // Confirmed fixture profiles remain pending: staging RM and identity
            // confirmation gates are intentionally closed.
            'status' => ($profile['registration_status'] ?? null) === 'REJECTED' ? 'REJECTED' : 'PENDING_VERIFICATION',
            'answers' => $answers,
            'created_at' => $createdAt->format('Y-m-d H:i:sP'),
        ];
    }
}
