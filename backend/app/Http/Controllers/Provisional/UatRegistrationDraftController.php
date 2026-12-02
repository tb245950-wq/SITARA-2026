<?php

namespace App\Http\Controllers\Provisional;

use App\Http\Controllers\Controller;
use App\Patients\PatientRegistrationDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UatRegistrationDraftController extends Controller
{
    public function store(Request $request, PatientRegistrationDraftService $drafts): JsonResponse
    {
        $data = $request->validate([
            'form_code' => ['required', 'in:FORM-001,FORM-002'], 'draft_token' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{40,100}$/D'],
            'answers' => ['required', 'array'], 'service_requested' => ['nullable', 'string', 'max:160'],
            'reminder_consent' => ['required', 'boolean'], 'request_summary' => ['nullable', 'string', 'max:1000'],
        ]);
        $draft = $drafts->save($data['draft_token'], $data['form_code'], $data['answers'], $data['service_requested'] ?? null,
            (bool) $data['reminder_consent'], $data['request_summary'] ?? null);

        return response()->json(['data' => ['form_code' => $draft->form_code, 'answers' => $draft->answers,
            'service_requested' => $draft->service_requested, 'reminder_consent' => $draft->reminder_consent,
            'request_summary' => $draft->request_summary, 'expires_at' => $draft->expires_at], 'synthetic_only' => true], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, PatientRegistrationDraftService $drafts): JsonResponse
    {
        $token = $this->token($request);
        $draft = $drafts->find($token);
        abort_unless($draft, 404, 'Draft not found or expired.');

        return response()->json(['data' => ['form_code' => $draft->form_code, 'answers' => $draft->answers,
            'service_requested' => $draft->service_requested, 'reminder_consent' => $draft->reminder_consent,
            'request_summary' => $draft->request_summary, 'expires_at' => $draft->expires_at], 'synthetic_only' => true])
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, PatientRegistrationDraftService $drafts): JsonResponse
    {
        $token = $this->token($request);
        abort_unless($drafts->find($token), 404, 'Draft not found or expired.');
        $data = $request->validate([
            'form_code' => ['required', 'in:FORM-001,FORM-002'], 'answers' => ['required', 'array'],
            'service_requested' => ['nullable', 'string', 'max:160'], 'reminder_consent' => ['required', 'boolean'],
            'request_summary' => ['nullable', 'string', 'max:1000'],
        ]);
        $draft = $drafts->save($token, $data['form_code'], $data['answers'], $data['service_requested'] ?? null,
            (bool) $data['reminder_consent'], $data['request_summary'] ?? null);

        return response()->json(['data' => ['form_code' => $draft->form_code, 'answers' => $draft->answers,
            'service_requested' => $draft->service_requested, 'reminder_consent' => $draft->reminder_consent,
            'request_summary' => $draft->request_summary, 'expires_at' => $draft->expires_at], 'synthetic_only' => true])
            ->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, PatientRegistrationDraftService $drafts): JsonResponse
    {
        $drafts->delete($this->token($request));

        return response()->json(['deleted' => true, 'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    private function token(Request $request): string
    {
        $token = $request->header('X-UAT-Draft-Token');
        abort_unless(is_string($token) && preg_match('/^[A-Za-z0-9_-]{40,100}$/D', $token), 422, 'A valid draft token is required.');

        return $token;
    }
}
