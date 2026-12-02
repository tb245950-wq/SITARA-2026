<?php

namespace App\Http\Controllers;

use App\Models\PatientRegistration;
use App\Patients\PatientIntakeFormRegistry;
use App\Patients\PatientRegistrationAccess;
use App\Patients\RegistrationConfirmationService;
use App\Security\LocalDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class PatientRegistrationController
{
    public function analytics(Request $request): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.read');

        $today = now()->startOfDay();
        $from = $today->copy()->subDays(6);
        $daily = PatientRegistration::query()
            ->whereBetween('created_at', [$from, $today->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        $dailyTotals = collect(range(6, 0))->map(function (int $daysAgo) use ($today, $daily): array {
            $date = $today->copy()->subDays($daysAgo);
            $key = $date->toDateString();

            return ['date' => $key, 'label' => $date->translatedFormat('D'), 'total' => (int) ($daily[$key] ?? 0)];
        })->values();

        return response()->json([
            'data' => ['registrations_last_7_days' => $dailyTotals],
        ])->header('Cache-Control', 'no-store');
    }

    public function forms(Request $request, PatientIntakeFormRegistry $forms): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.read');

        return response()->json(['data' => $forms->all()])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.read');
        $input = Validator::make($request->query(), [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'status' => ['sometimes', 'string', 'in:ALL,PENDING_VERIFICATION,CONFIRMED,REJECTED'],
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'form_code' => ['sometimes', 'nullable', 'string', 'in:FORM-001,FORM-002'],
        ])->validate();
        $perPage = (int) ($input['per_page'] ?? 20);
        $query = PatientRegistration::query();
        if (($input['status'] ?? 'PENDING_VERIFICATION') !== 'ALL') {
            $query->where('status', $input['status'] ?? 'PENDING_VERIFICATION');
        }
        if (! empty($input['form_code'])) {
            $query->where('form_code', $input['form_code']);
        }
        if ($search = trim((string) ($input['search'] ?? ''))) {
            $search = preg_replace('/^REG[- ]?/i', '', $search) ?: $search;
            $pattern = '%'.$search.'%';
            $query->where(function ($builder) use ($pattern): void {
                $builder->whereRaw("identity_data->>'patient_name' ILIKE ?", [$pattern])
                    ->orWhereRaw("form_answers->>'child_full_name' ILIKE ?", [$pattern])
                    ->orWhereRaw("form_answers->>'patient_name' ILIKE ?", [$pattern])
                    ->orWhereRaw("form_answers->>'phone' ILIKE ?", [$pattern])
                    ->orWhereRaw("form_answers->>'guardian_phone' ILIKE ?", [$pattern])
                    ->orWhereRaw("form_answers->>'closest_contact_phone' ILIKE ?", [$pattern])
                    ->orWhereRaw('CAST(id AS TEXT) ILIKE ?', [$pattern]);
            });
        }
        $paginator = $query
            ->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        return response()->json(['data' => $paginator->getCollection()->map(function (PatientRegistration $registration): array {
            $answers = $registration->form_answers ?? [];

            return [
                'id' => $registration->id, 'status' => $registration->status, 'form_code' => $registration->form_code,
                'patient_name' => $registration->identity_data['patient_name'] ?? $answers['child_full_name'] ?? $answers['patient_name'] ?? null,
                'category' => $registration->form_code === 'FORM-001' ? 'Anak' : 'Dewasa',
                'contact_name' => $answers['closest_contact_name'] ?? $answers['guardian_name'] ?? null,
                'contact_phone' => $answers['closest_contact_phone'] ?? $answers['guardian_phone'] ?? $answers['phone'] ?? null,
                'created_at' => $registration->created_at,
            ];
        })->values(), 'meta' => ['current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'total' => $paginator->total()]])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, PatientIntakeFormRegistry $forms): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.create');
        $data = Validator::make($request->all(), [
            'form_code' => ['required', 'string', 'in:FORM-001,FORM-002'],
            'answers' => ['required', 'array'],
        ])->validate();
        abort_if(array_diff(array_keys($request->all()), ['form_code', 'answers']) !== [], 422, 'Only intake form fields are permitted.');
        $answers = $forms->validateAnswers($data['form_code'], $data['answers']);
        $identity = $forms->identityProjection($data['form_code'], $answers);
        $idempotencyKey = $request->header('Idempotency-Key');
        abort_unless(is_string($idempotencyKey) && preg_match('/^[A-Za-z0-9._:-]{8,100}$/D', $idempotencyKey), 422, 'A valid Idempotency-Key header is required.');
        $keyHash = hash('sha256', $idempotencyKey);
        $requestHash = hash('sha256', json_encode(['form_code' => $data['form_code'], 'answers' => $answers], JSON_THROW_ON_ERROR));
        $actor = $request->user();

        [$registration, $replayed] = DB::transaction(function () use ($data, $answers, $identity, $keyHash, $requestHash, $actor): array {
            $inserted = DB::table('patient_registrations')->insertOrIgnore([
                'status' => 'PENDING_VERIFICATION', 'identity_data' => json_encode($identity === [] ? (object) [] : $identity, JSON_THROW_ON_ERROR),
                'form_code' => $data['form_code'], 'form_answers' => json_encode($answers, JSON_THROW_ON_ERROR),
                'idempotency_key' => $keyHash, 'request_hash' => $requestHash, 'created_by_user_id' => $actor->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $registration = PatientRegistration::query()->where('idempotency_key', $keyHash)->lockForUpdate()->firstOrFail();
            if (! hash_equals((string) $registration->request_hash, $requestHash)) {
                abort(409, 'Idempotency key was already used for a different registration submission.');
            }
            if ($inserted) {
                DB::table('registration_intake_events')->insert(['actor_id' => $actor->id, 'registration_id' => $registration->id,
                    'event_type' => 'registration.submitted', 'created_at' => now()]);
            }
            if ($this->provisionalUatEnabled()) {
                DB::table('uat_registration_details')->updateOrInsert(
                    ['registration_id' => $registration->id],
                    ['service_requested' => null, 'request_summary' => 'Entered by an administrator in isolated synthetic UAT.',
                        'reminder_consent' => 'unknown', 'created_at' => now(), 'updated_at' => now()],
                );
            }

            return [$registration, ! $inserted];
        }, attempts: 3);

        return response()->json(['data' => $this->present($registration, app(PatientIntakeFormRegistry::class)), 'replayed' => $replayed], $replayed ? 200 : 201)
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $registration, PatientIntakeFormRegistry $forms): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.read');
        $record = PatientRegistration::query()->findOrFail($registration);

        return response()->json(['data' => $this->present($record, $forms), 'confirmation' => RegistrationConfirmationService::availability()])
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, int $registration, PatientIntakeFormRegistry $forms): JsonResponse
    {
        PatientRegistrationAccess::authorize($request->user(), 'patients.registration.update');
        $data = Validator::make($request->all(), ['answers' => ['required', 'array']])->validate();
        abort_if(array_diff(array_keys($request->all()), ['answers']) !== [], 422, 'Only permitted intake answer fields can be edited.');

        $record = DB::transaction(function () use ($registration, $data, $forms, $request): PatientRegistration {
            $record = PatientRegistration::query()->lockForUpdate()->findOrFail($registration);
            abort_unless($record->status === 'PENDING_VERIFICATION', 409, 'Only pending registrations can be edited.');
            $updates = $forms->validateAnswers($record->form_code, $data['answers']);
            $answers = array_replace($record->form_answers ?? [], $updates);
            $identity = $forms->identityProjection($record->form_code, $answers);
            $record->forceFill(['form_answers' => $answers, 'identity_data' => $identity, 'updated_by_user_id' => $request->user()->id])->save();
            DB::table('registration_intake_events')->insert(['actor_id' => $request->user()->id, 'registration_id' => $record->id,
                'event_type' => 'registration.updated', 'created_at' => now()]);

            return $record->refresh();
        }, attempts: 3);

        return response()->json(['data' => $this->present($record, $forms)])->header('Cache-Control', 'no-store');
    }

    private function present(PatientRegistration $registration, PatientIntakeFormRegistry $forms): array
    {
        return ['id' => $registration->id, 'status' => $registration->status, 'form_code' => $registration->form_code,
            'form_title' => $registration->form_code ? $forms->definition($registration->form_code)['title'] : null,
            'answers' => $registration->form_answers ?? [], 'identity' => $registration->identity_data ?? [],
            'created_at' => $registration->created_at, 'updated_at' => $registration->updated_at,
            'rm_number' => $registration->status === 'CONFIRMED' ? $registration->patient?->rmRecord?->rm_number : null];
    }

    private function provisionalUatEnabled(): bool
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        return app()->environment('testing')
            ? (bool) config('provisional_operations.uat.enabled') && (bool) config('provisional_operations.uat.synthetic_only')
                && str_ends_with($database, '_provisional')
            : LocalDemo::enabled() && (bool) config('provisional_operations.uat.enabled')
                && (bool) config('provisional_operations.uat.synthetic_only') && str_ends_with($database, '_provisional');
    }
}
