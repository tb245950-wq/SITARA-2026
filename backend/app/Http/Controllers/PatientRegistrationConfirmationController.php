<?php

namespace App\Http\Controllers;

use App\Patients\RegistrationConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PatientRegistrationConfirmationController
{
    public function __invoke(Request $request, int $registration, RegistrationConfirmationService $service): JsonResponse
    {
        $result = $service->confirm($registration, $request->user());

        return response()->json(['data' => [
            'registration_id' => $result['registration']->id,
            'status' => $result['registration']->status,
            'patient_id' => $result['patient']->id,
            'rm_number' => $result['rm_record']->rm_number,
            'replayed' => $result['replayed'],
        ]], $result['replayed'] ? 200 : 201)->header('Cache-Control', 'no-store');
    }
}
