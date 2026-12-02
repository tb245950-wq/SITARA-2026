<?php

namespace App\Http\Controllers\Provisional;

use App\Http\Controllers\Controller;
use App\Patients\PatientIntakeFormRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class UatPublicRegistrationController extends Controller
{
    public function store(Request $request, PatientIntakeFormRegistry $forms): JsonResponse
    {
        $input = Validator::make($request->all(), [
            'form_code' => ['required', 'in:FORM-001,FORM-002'], 'answers' => ['required', 'array'],
            'service_requested' => ['required', 'string', 'max:160'], 'reminder_consent' => ['required', 'boolean'],
            'request_summary' => ['required', 'string', 'min:3', 'max:1000'],
        ])->validate();
        abort_if(array_diff(array_keys($request->all()), ['form_code', 'answers', 'service_requested', 'reminder_consent', 'request_summary']) !== [], 422, 'Only supported synthetic UAT registration data is accepted.');
        $answers = $forms->validateAnswers($input['form_code'], $input['answers']);
        $identity = $forms->identityProjection($input['form_code'], $answers);
        $required = $input['form_code'] === 'FORM-001'
            ? ['patient_name', 'sex', 'birth_place_date']
            : ['patient_name', 'birth_place_date', 'address', 'phone'];
        foreach ($required as $field) {
            abort_if(trim((string) ($identity[$field] ?? '')) === '', 422, 'Required identity and contact fields must be completed.');
        }
        if ($input['form_code'] === 'FORM-001') {
            abort_if(trim((string) ($answers['closest_contact_name'] ?? '')) === ''
                || trim((string) ($answers['closest_contact_phone'] ?? '')) === '', 422,
                'A synthetic guardian name and contact number are required.');
        }
        $idempotencyKey = $request->header('Idempotency-Key');
        abort_unless(is_string($idempotencyKey) && preg_match('/^[A-Za-z0-9._:-]{8,100}$/D', $idempotencyKey), 422, 'A valid Idempotency-Key header is required.');
        $keyHash = hash('sha256', $idempotencyKey);
        $requestHash = hash('sha256', json_encode(['form_code' => $input['form_code'], 'answers' => $answers,
            'service_requested' => $input['service_requested'], 'reminder_consent' => (bool) $input['reminder_consent'],
            'request_summary' => $input['request_summary']], JSON_THROW_ON_ERROR));
        $registrationId = DB::transaction(function () use ($input, $answers, $identity, $keyHash, $requestHash): int {
            DB::table('patient_registrations')->insertOrIgnore([
                'status' => 'PENDING_VERIFICATION', 'identity_data' => json_encode($identity, JSON_THROW_ON_ERROR),
                'form_code' => $input['form_code'], 'form_answers' => json_encode($answers, JSON_THROW_ON_ERROR),
                'idempotency_key' => $keyHash, 'request_hash' => $requestHash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $registration = DB::table('patient_registrations')->where('idempotency_key', $keyHash)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals((string) $registration->request_hash, $requestHash), 409, 'Idempotency key was already used for different registration data.');
            DB::table('uat_registration_details')->updateOrInsert(['registration_id' => $registration->id], [
                'service_requested' => $input['service_requested'], 'reminder_consent' => $input['reminder_consent'] ? 'synthetic_opt_in' : 'unknown',
                'request_summary' => $input['request_summary'],
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return (int) $registration->id;
        }, attempts: 3);

        return response()->json(['data' => ['id' => $registrationId, 'status' => 'PENDING_VERIFICATION', 'form_code' => $input['form_code']],
            'synthetic_only' => true, 'official_rm_issued' => false], 201)->header('Cache-Control', 'no-store');
    }
}
