<?php

namespace App\Patients;

use App\Models\Uat\UatRegistrationDraft;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PatientRegistrationDraftService
{
    public function save(string $token, string $formCode, array $answers, ?string $service, bool $consent, ?string $summary): UatRegistrationDraft
    {
        $cleanAnswers = app(PatientIntakeFormRegistry::class)->validateAnswers($formCode, $answers);
        $tokenHash = hash('sha256', $token);

        return DB::transaction(function () use ($tokenHash, $formCode, $cleanAnswers, $service, $consent, $summary): UatRegistrationDraft {
            $draft = UatRegistrationDraft::query()->where('token_hash', $tokenHash)->lockForUpdate()->first();
            if ($draft && $draft->form_code !== $formCode) {
                throw ValidationException::withMessages(['form_code' => 'A saved draft cannot be changed to another registration form.']);
            }
            if (! $draft) {
                $draft = new UatRegistrationDraft(['token_hash' => $tokenHash, 'form_code' => $formCode]);
            }
            $draft->forceFill([
                'answers' => $cleanAnswers, 'service_requested' => $service,
                'reminder_consent' => $consent, 'request_summary' => $summary,
                'expires_at' => now()->addHours(72),
            ])->save();

            return $draft->refresh();
        }, attempts: 3);
    }

    public function find(string $token): ?UatRegistrationDraft
    {
        $draft = UatRegistrationDraft::query()->where('token_hash', hash('sha256', $token))->first();
        if ($draft && $draft->expires_at->isPast()) {
            $draft->delete();

            return null;
        }

        return $draft;
    }

    public function delete(string $token): void
    {
        UatRegistrationDraft::query()->where('token_hash', hash('sha256', $token))->delete();
    }
}
