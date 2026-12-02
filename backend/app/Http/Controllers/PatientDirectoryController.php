<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Patients\PatientDirectoryAccess;
use App\Security\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class PatientDirectoryController
{
    public function index(Request $request): JsonResponse
    {
        PatientDirectoryAccess::authorize($request->user());
        $filters = Validator::make($request->query(), [
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'rm_status' => ['sometimes', 'in:ALL,NOT_ISSUED,ISSUED'],
        ])->validate();

        $query = Patient::query()->leftJoin('rm_records', 'rm_records.patient_id', '=', 'patients.id')
            ->select(['patients.id', 'patients.patient_name', 'patients.preferred_name', 'patients.created_at', 'rm_records.rm_number']);
        if (($filters['rm_status'] ?? 'ALL') === 'NOT_ISSUED') {
            $query->whereNull('rm_records.rm_number');
        } elseif (($filters['rm_status'] ?? 'ALL') === 'ISSUED') {
            $query->whereNotNull('rm_records.rm_number');
        }
        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('patients.patient_name', 'ilike', '%'.$search.'%')
                    ->orWhere('patients.preferred_name', 'ilike', '%'.$search.'%')
                    ->orWhere('rm_records.rm_number', 'ilike', '%'.$search.'%');
            });
        }
        $patients = $query->orderBy('patients.patient_name')->orderBy('patients.id')->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $patients->getCollection()->map(fn ($patient): array => [
                'id' => $patient->id,
                'name' => $patient->preferred_name ?: $patient->patient_name ?: 'Nama belum tersedia',
                'rm_number' => $patient->rm_number,
                'created_at' => $patient->created_at,
            ])->values(),
            'meta' => ['current_page' => $patients->currentPage(), 'last_page' => $patients->lastPage(), 'total' => $patients->total()],
        ])->header('Cache-Control', 'no-store');
    }

    public function report(Request $request, int $patient): JsonResponse
    {
        PatientDirectoryAccess::authorize($request->user());
        $record = Patient::query()->leftJoin('rm_records', 'rm_records.patient_id', '=', 'patients.id')
            ->where('patients.id', $patient)
            ->select(['patients.id', 'patients.patient_name', 'patients.preferred_name', 'patients.created_at', 'rm_records.rm_number'])
            ->firstOrFail();
        $registrations = DB::table('patient_registrations')->where('patient_id', $record->id)
            ->orderByDesc('created_at')->get(['id', 'form_code', 'status', 'created_at', 'confirmed_at'])
            ->map(fn ($registration): array => [
                'id' => $registration->id,
                'form_code' => $registration->form_code,
                'status' => $registration->status,
                'created_at' => $registration->created_at,
                'confirmed_at' => $registration->confirmed_at,
            ])->values();
        Audit::record('patient.report.view', $request->user()->id, $record->id);

        return response()->json(['data' => [
            'id' => $record->id,
            'name' => $record->preferred_name ?: $record->patient_name ?: 'Nama belum tersedia',
            'rm_number' => $record->rm_number,
            'registered_at' => $record->created_at,
            'registrations' => $registrations,
        ]])->header('Cache-Control', 'no-store');
    }
}
