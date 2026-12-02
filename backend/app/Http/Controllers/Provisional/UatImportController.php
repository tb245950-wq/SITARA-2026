<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UatImportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->admin($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:dry_run,committed,reverted'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = DB::table('uat_import_batches as batches')
            ->leftJoin('users as creator', 'creator.id', '=', 'batches.created_by')
            ->leftJoin('users as committer', 'committer.id', '=', 'batches.committed_by')
            ->leftJoin('users as reverter', 'reverter.id', '=', 'batches.reverted_by')
            ->orderByDesc('batches.id')
            ->select('batches.*', 'creator.name as created_by_name', 'committer.name as committed_by_name', 'reverter.name as reverted_by_name');
        if (isset($filters['status'])) {
            $query->where('batches.status', $filters['status']);
        }
        if (isset($filters['q'])) {
            $term = trim($filters['q']);
            if ($term !== '') {
                $query->where(function ($search) use ($term): void {
                    $search->where('batches.batch_code', 'ilike', '%'.$term.'%')
                        ->orWhere('batches.source_filename', 'ilike', '%'.$term.'%');
                });
            }
        }
        $batches = $query->paginate((int) ($filters['per_page'] ?? 20), ['*'], 'page', (int) ($filters['page'] ?? 1));

        return response()->json(['data' => $batches])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $batch): JsonResponse
    {
        $this->admin($request);

        return response()->json(['data' => $this->batch($batch), 'synthetic_only' => true])
            ->header('Cache-Control', 'no-store');
    }

    public function dryRun(Request $request): JsonResponse
    {
        $actor = $this->admin($request);
        $data = $request->validate([
            'filename' => ['required', 'string', 'max:180'],
            'mapping' => ['required', 'array'],
            'mapping.name' => ['required', 'string', 'max:100'],
            'mapping.date_of_birth' => ['nullable', 'string', 'max:100'],
            'mapping.sex' => ['nullable', 'string', 'max:100'],
            'mapping.phone' => ['nullable', 'string', 'max:100'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*' => ['required', 'array'],
        ]);
        $batchId = DB::transaction(function () use ($data, $actor): int {
            $rows = [];
            $valid = 0;
            $seenNames = [];
            foreach ($data['rows'] as $index => $row) {
                $payload = [
                    'full_name' => trim((string) ($row[$data['mapping']['name']] ?? '')),
                    'date_of_birth' => ($data['mapping']['date_of_birth'] ?? null) ? ($row[$data['mapping']['date_of_birth']] ?? null) : null,
                    'sex' => ($data['mapping']['sex'] ?? null) ? ($row[$data['mapping']['sex']] ?? null) : null,
                    'phone' => ($data['mapping']['phone'] ?? null) ? ($row[$data['mapping']['phone']] ?? null) : null,
                ];
                $errors = [];
                if ($payload['full_name'] === '' || mb_strlen($payload['full_name']) > 160) {
                    $errors[] = 'Nama wajib diisi (maksimal 160 karakter).';
                }
                if ($payload['date_of_birth'] !== null) {
                    $date = (string) $payload['date_of_birth'];
                    $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                        $errors[] = 'Tanggal lahir harus tanggal kalender valid dengan format YYYY-MM-DD.';
                    } elseif ($parsedDate > new \DateTimeImmutable('today')) {
                        $errors[] = 'Tanggal lahir tidak boleh berada di masa depan.';
                    }
                }
                if ($payload['sex'] !== null && ! in_array($payload['sex'], ['male', 'female', 'unknown'], true)) {
                    $errors[] = 'Jenis kelamin harus male, female, atau unknown.';
                }
                $normalizedName = mb_strtolower(preg_replace('/\s+/u', ' ', trim($payload['full_name'])) ?? $payload['full_name']);
                $duplicateInBatch = $normalizedName !== '' && isset($seenNames[$normalizedName]);
                if ($normalizedName !== '') {
                    $seenNames[$normalizedName] = true;
                }
                $duplicateInPatients = $normalizedName !== '' && DB::table('uat_patient_profiles')
                    ->whereRaw("lower(regexp_replace(trim(full_name), '\\s+', ' ', 'g')) = ?", [$normalizedName])->exists();
                if ($duplicateInBatch || $duplicateInPatients) {
                    $errors[] = 'Nama mirip pasien DEMO yang sudah ada; periksa manual.';
                }
                if ($errors === []) {
                    $valid++;
                }
                $rows[] = ['row_number' => $index + 1, 'synthetic_payload' => $payload, 'validation_errors' => $errors, 'status' => $errors ? 'invalid' : 'valid'];
            }
            $id = DB::table('uat_import_batches')->insertGetId([
                'batch_code' => 'DEMO-IMP-'.Str::upper(Str::random(10)), 'source_filename' => basename($data['filename']),
                'status' => 'dry_run', 'column_mapping' => json_encode($data['mapping'], JSON_THROW_ON_ERROR),
                'row_count' => count($rows), 'valid_count' => $valid, 'invalid_count' => count($rows) - $valid,
                'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($rows as $row) {
                DB::table('uat_import_rows')->insert([
                    'batch_id' => $id, 'row_number' => $row['row_number'],
                    'synthetic_payload' => json_encode($row['synthetic_payload'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'validation_errors' => json_encode($row['validation_errors'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'status' => $row['status'], 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $id;
        });

        return response()->json(['data' => $this->batch($batchId), 'synthetic_only' => true], 201)->header('Cache-Control', 'no-store');
    }

    public function commit(Request $request, int $batch): JsonResponse
    {
        $actor = $this->admin($request);
        $result = DB::transaction(function () use ($batch, $actor): array {
            $row = DB::table('uat_import_batches')->where('id', $batch)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'dry_run' && (int) $row->invalid_count === 0, 409, 'Only a fully valid dry-run batch can be committed.');
            $created = [];
            foreach (DB::table('uat_import_rows')->where('batch_id', $batch)->orderBy('row_number')->lockForUpdate()->get() as $item) {
                $p = json_decode($item->synthetic_payload, true, 512, JSON_THROW_ON_ERROR);
                $patientId = (int) DB::table('patients')->insertGetId([
                    'patient_name' => $p['full_name'], 'birth_place_date' => $p['date_of_birth'], 'sex' => $p['sex'], 'phone' => $p['phone'], 'created_at' => now(), 'updated_at' => now(),
                ]);
                $code = 'DEMO-UAT-'.Str::padLeft((string) $patientId, 6, '0');
                DB::table('uat_patient_profiles')->insert(['patient_id' => $patientId, 'demo_code' => $code, 'full_name' => $p['full_name'],
                    'date_of_birth' => $p['date_of_birth'], 'sex' => $p['sex'], 'contact_phone' => $p['phone'], 'created_at' => now(), 'updated_at' => now()]);
                DB::table('uat_import_rows')->where('id', $item->id)->update(['patient_id' => $patientId, 'status' => 'committed', 'updated_at' => now()]);
                $created[] = ['patient_id' => $patientId, 'demo_code' => $code];
            }
            DB::table('uat_import_batches')->where('id', $batch)->update(['status' => 'committed', 'committed_by' => $actor->id, 'committed_at' => now(), 'updated_at' => now()]);

            return $created;
        });

        return response()->json(['data' => ['batch' => $this->batch($batch), 'patients' => $result], 'synthetic_only' => true]);
    }

    public function rollback(Request $request, int $batch): JsonResponse
    {
        $actor = $this->admin($request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        DB::transaction(function () use ($batch, $actor, $data): void {
            $row = DB::table('uat_import_batches')->where('id', $batch)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'committed', 409, 'Only committed synthetic import batches can be reverted.');
            $ids = DB::table('uat_import_rows')->where('batch_id', $batch)->whereNotNull('patient_id')->pluck('patient_id');
            foreach ($ids as $id) {
                abort_if($this->patientHasLinkedData((int) $id), 409,
                    'A patient has linked administrative, clinical, scheduling, package, payment or reminder data and cannot be deleted. Revert requires an unused imported patient.');
                DB::table('uat_patient_profiles')->where('patient_id', $id)->delete();
                DB::table('uat_import_rows')->where('batch_id', $batch)->where('patient_id', $id)
                    ->update(['patient_id' => null, 'status' => 'reverted', 'updated_at' => now()]);
                DB::table('patients')->where('id', $id)->delete();
            }
            DB::table('uat_import_batches')->where('id', $batch)->update([
                'status' => 'reverted', 'reverted_at' => now(), 'reverted_by' => $actor->id,
                'rollback_reason' => trim($data['reason']), 'updated_at' => now(),
            ]);
        });

        return response()->json(['data' => $this->batch($batch), 'synthetic_only' => true]);
    }

    private function batch(int $id): array
    {
        $batch = (array) DB::table('uat_import_batches as batches')
            ->leftJoin('users as creator', 'creator.id', '=', 'batches.created_by')
            ->leftJoin('users as committer', 'committer.id', '=', 'batches.committed_by')
            ->leftJoin('users as reverter', 'reverter.id', '=', 'batches.reverted_by')
            ->where('batches.id', $id)
            ->select('batches.*', 'creator.name as created_by_name', 'committer.name as committed_by_name', 'reverter.name as reverted_by_name')
            ->firstOrFail();
        $batch['rows'] = DB::table('uat_import_rows as rows')
            ->leftJoin('uat_patient_profiles as patients', 'patients.patient_id', '=', 'rows.patient_id')
            ->where('rows.batch_id', $id)->orderBy('rows.row_number')
            ->select('rows.*', 'patients.demo_code as patient_demo_code', 'patients.full_name as patient_full_name')->get()
            ->map(function (object $row): object {
                $row->synthetic_payload = json_decode($row->synthetic_payload, true, 512, JSON_THROW_ON_ERROR);
                $row->validation_errors = json_decode($row->validation_errors, true, 512, JSON_THROW_ON_ERROR);

                return $row;
            });

        return $batch;
    }

    private function patientHasLinkedData(int $patientId): bool
    {
        foreach ([
            'appointments', 'patient_service_enrollments', 'patient_practitioner_assignments',
            'patient_consents', 'administrative_session_history', 'clinical_documents', 'application_audit_events',
            'rm_records', 'uat_patient_guardians', 'uat_therapy_packages', 'uat_invoices',
        ] as $table) {
            if (DB::table($table)->where('patient_id', $patientId)->exists()) {
                return true;
            }
        }

        if (DB::table('patient_assignment_events as events')
            ->join('patient_practitioner_assignments as assignments', 'assignments.id', '=', 'events.assignment_id')
            ->where('assignments.patient_id', $patientId)->exists()
            || DB::table('patient_service_enrollment_events as events')
                ->join('patient_service_enrollments as enrollments', 'enrollments.id', '=', 'events.enrollment_id')
                ->where('enrollments.patient_id', $patientId)->exists()) {
            return true;
        }

        if (DB::table('patient_registrations')
            ->where('patient_id', $patientId)->orWhere('verified_patient_id', $patientId)->exists()) {
            return true;
        }

        if (DB::table('uat_reminder_simulations as reminders')
            ->join('appointments', 'appointments.id', '=', 'reminders.appointment_id')
            ->where('appointments.patient_id', $patientId)->exists()) {
            return true;
        }

        return false;
    }

    private function admin(Request $request): object
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read'), 403);

        return $user;
    }
}
