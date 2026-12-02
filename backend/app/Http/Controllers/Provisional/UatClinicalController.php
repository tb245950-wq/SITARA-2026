<?php

namespace App\Http\Controllers\Provisional;

use App\Clinical\ClinicalDocumentAccess;
use App\Clinical\ClinicalDraftService;
use App\Clinical\UatClinicalTemplateCatalog;
use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Models\Clinical\ClinicalDocument;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class UatClinicalController extends Controller
{
    public function templates(Request $request): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $profession = $profile->profession_code;
        $allowedCodes = $profession === 'OT'
            ? ['UAT-THERAPY-NOTE', 'UAT-THERAPY-EVALUATION', 'UAT-THERAPY-PROGRESS']
            : ['UAT-PSYCHOLOGY-OBSERVATION', 'UAT-PSYCHOLOGY-PROGRESS', 'UAT-PSYCHOLOGY-CASE', 'UAT-PSYCHOLOGY-REFERRAL'];
        $catalogOrders = collect(UatClinicalTemplateCatalog::definitions())
            ->mapWithKeys(fn (array $definition): array => [$definition['code'] => array_keys($definition['field_schema'])]);
        $catalogOrders['UAT-THERAPY-NOTE'] = ['session_summary', 'next_step'];
        $rows = DB::table('clinical_document_templates as t')->join('template_versions as v', 'v.clinical_document_template_id', '=', 't.id')
            ->whereIn('t.code', $allowedCodes)->where('t.status', 'active')->where('v.status', 'active')
            ->select('t.id as template_id', 't.code', 't.name', 'v.id as version_id', 'v.version', 'v.definition')->orderBy('t.name')->get()
            ->map(function ($row) use ($catalogOrders): object {
                $definition = is_array($row->definition) ? $row->definition : json_decode((string) $row->definition, true);
                unset($row->definition);
                $schema = is_array($definition) ? ($definition['field_schema'] ?? []) : [];
                $row->field_schema = [];
                $order = is_array($definition['field_order'] ?? null) && array_is_list($definition['field_order'])
                    ? $definition['field_order'] : ($catalogOrders[$row->code] ?? array_keys($schema));
                foreach ($order as $name) {
                    $field = $schema[$name] ?? null;
                    if (is_array($field)) {
                        $row->field_schema[] = ['name' => (string) $name, ...$field];
                    }
                }

                return $row;
            });

        return response()->json(['data' => $rows, 'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    public function appointments(Request $request): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $rows = DB::table('appointments as a')->join('uat_patient_profiles as p', 'p.patient_id', '=', 'a.patient_id')
            ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
            ->leftJoin('appointment_attendance as att', 'att.appointment_id', '=', 'a.id')
            ->where('a.practitioner_profile_id', $profile->id)
            ->where('p.demo_code', 'like', 'DEMO-UAT-%')->where('service.code', 'like', 'SYN-UAT-%')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('patient_practitioner_assignments as x')->whereColumn('x.id', 'a.assignment_id')
                ->whereColumn('x.patient_id', 'a.patient_id')->whereColumn('x.practitioner_profile_id', 'a.practitioner_profile_id')
                ->whereColumn('x.service_id', 'a.service_id')
                ->where('x.status', 'active')->whereRaw('x.effective_from <= a.starts_at::date')->where(fn ($q2) => $q2->whereNull('x.effective_to')->orWhereRaw('x.effective_to >= a.starts_at::date')))
            ->orderBy('a.starts_at')->limit(100)->get(['a.id', 'a.starts_at', 'a.duration_minutes', 'a.status', 'att.status as attendance', 'p.demo_code', 'p.full_name']);

        return response()->json(['data' => $rows])->header('Cache-Control', 'no-store');
    }

    public function documents(Request $request, ClinicalDocumentAccess $access): JsonResponse
    {
        $user = $request->user();
        $profile = $this->profile($user);
        abort_unless($profile, 403);
        $documents = ClinicalDocument::query()->where('practitioner_profile_id', $profile->id)->latest()->limit(100)->get()
            ->filter(fn (ClinicalDocument $document) => $access->mayRead($user, $document))
            ->map(function (ClinicalDocument $document): array {
                $version = DB::table('clinical_document_versions')->where('clinical_document_id', $document->id)->orderByDesc('version_number')->first();
                $versions = DB::table('clinical_document_versions')->where('clinical_document_id', $document->id)->orderBy('version_number')
                    ->get(['id', 'version_number', 'lifecycle_state', 'content_sha256', 'created_at', 'content', 'signed_at', 'signed_by', 'amendment_reason', 'amends_version'])
                    ->map(function ($version): object {
                        if (is_string($version->content)) {
                            $version->content = json_decode($version->content, true) ?: [];
                        }

                        return $version;
                    });
                $patient = DB::table('uat_patient_profiles')->where('patient_id', $document->patient_id)->first();
                $content = $version?->content;
                if (is_string($content)) {
                    $content = json_decode($content, true);
                }

                return ['id' => $document->id, 'status' => $document->status, 'kind' => $document->document_kind,
                    'appointment_id' => $document->appointment_id, 'current_version' => $document->current_version, 'demo_code' => $patient?->demo_code,
                    'patient_name' => $patient?->full_name, 'content' => is_array($content) ? $content : [], 'versions' => $versions];
            })->values();

        return response()->json(['data' => $documents, 'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    public function create(Request $request, ClinicalDraftService $drafts): JsonResponse
    {
        $user = $request->user();
        $profile = $this->profile($user);
        abort_unless($profile, 403);
        $data = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'template_version_id' => ['required', 'integer', 'exists:template_versions,id'],
            'document_kind' => ['required', 'string', 'in:therapy_session_note,therapy_evaluation,therapy_daily_progress,psychology_observation,psychology_progress_draft,psychology_case_draft,psychology_referral_draft'],
            'content' => ['required', 'array'],
        ]);
        $kindToTemplate = [
            'therapy_session_note' => ['UAT-THERAPY-NOTE', 'OT'],
            'therapy_evaluation' => ['UAT-THERAPY-EVALUATION', 'OT'],
            'therapy_daily_progress' => ['UAT-THERAPY-PROGRESS', 'OT'],
            'psychology_observation' => ['UAT-PSYCHOLOGY-OBSERVATION', 'PSY'],
            'psychology_progress_draft' => ['UAT-PSYCHOLOGY-PROGRESS', 'PSY'],
            'psychology_case_draft' => ['UAT-PSYCHOLOGY-CASE', 'PSY'],
            'psychology_referral_draft' => ['UAT-PSYCHOLOGY-REFERRAL', 'PSY'],
        ];
        [$requiredTemplateCode, $requiredProfession] = $kindToTemplate[$data['document_kind']];
        abort_unless($profile->profession_code === $requiredProfession, 403);
        $appointment = DB::table('appointments as a')->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'a.patient_id')
            ->join('patient_practitioner_assignments as assignment', 'assignment.id', '=', 'a.assignment_id')
            ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'a.practitioner_profile_id')
            ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
            ->where('a.id', $data['appointment_id'])->where('a.practitioner_profile_id', $profile->id)
            ->whereColumn('assignment.patient_id', 'a.patient_id')->whereColumn('assignment.practitioner_profile_id', 'a.practitioner_profile_id')
            ->whereColumn('assignment.service_id', 'a.service_id')->where('patient.demo_code', 'like', 'DEMO-UAT-%')
            ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('service.code', 'like', 'SYN-UAT-%')->first('a.*');
        abort_unless($appointment, 404);
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $appointment->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        abort_unless(DB::table('appointment_attendance')->where('appointment_id', $appointment->id)->whereIn('status', ['present', 'late'])->exists(),
            422, 'A present or late attendance record is required before saving the synthetic session draft.');
        $templateQuery = DB::table('template_versions as v')->join('clinical_document_templates as t', 't.id', '=', 'v.clinical_document_template_id')
            ->where('v.id', $data['template_version_id'])->where('t.code', 'like', 'UAT-%')
            ->where('t.status', 'active')->where('v.status', 'active');
        $templateQuery->where('t.code', $requiredTemplateCode);
        $template = $templateQuery->exists();
        abort_unless($template, 422, 'Only a synthetic UAT template can be used.');
        $document = $drafts->create((int) $appointment->patient_id, (int) $appointment->id, (int) $profile->id,
            (int) $data['template_version_id'], $data['document_kind'], $data['content'], (int) $user->id, 'synthetic_uat_document_draft');

        return response()->json(['data' => ['id' => $document->id, 'status' => $document->status, 'current_version' => $document->current_version], 'synthetic_only' => true], 201);
    }

    public function update(Request $request, int $document, ClinicalDraftService $drafts): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $data = $request->validate(['content' => ['required', 'array']]);
        abort_unless(ClinicalDocument::query()->whereKey($document)->where('practitioner_profile_id', $profile->id)->exists(), 404);
        $updated = $drafts->updateDraft($document, (int) $request->user()->id, $data['content']);

        return response()->json(['data' => ['id' => $updated->id, 'status' => $updated->status,
            'current_version' => $updated->current_version], 'synthetic_only' => true]);
    }

    public function restore(Request $request, int $document, ClinicalDraftService $drafts): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $data = $request->validate(['version_number' => ['required', 'integer', 'min:1']]);
        abort_unless(ClinicalDocument::query()->whereKey($document)->where('practitioner_profile_id', $profile->id)->exists(), 404);
        $restored = $drafts->restoreDraftVersion($document, (int) $data['version_number'], (int) $request->user()->id);

        return response()->json(['data' => ['id' => $restored->id, 'status' => $restored->status,
            'current_version' => $restored->current_version], 'synthetic_only' => true]);
    }

    public function sign(Request $request, int $document, ClinicalDraftService $drafts): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'confirmation' => ['required', 'accepted'],
        ]);
        abort_unless(ClinicalDocument::query()->whereKey($document)->where('practitioner_profile_id', $profile->id)->exists(), 404);
        $signed = $drafts->simulateSignature($document, (int) $request->user()->id, (int) $data['expected_version'], true);

        return response()->json(['data' => ['id' => $signed->id, 'status' => $signed->status,
            'current_version' => $signed->current_version, 'simulated' => true], 'synthetic_only' => true]);
    }

    public function amend(Request $request, int $document, ClinicalDraftService $drafts): JsonResponse
    {
        $profile = $this->profile($request->user());
        abort_unless($profile, 403);
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
            'content' => ['required', 'array'],
        ]);
        abort_unless(ClinicalDocument::query()->whereKey($document)->where('practitioner_profile_id', $profile->id)->exists(), 404);
        $amended = $drafts->createAmendmentDraft($document, (int) $request->user()->id,
            (int) $data['expected_version'], $data['reason'], $data['content']);

        return response()->json(['data' => ['id' => $amended->id, 'status' => $amended->status,
            'current_version' => $amended->current_version, 'simulated' => true], 'synthetic_only' => true], 201);
    }

    private function profile(?User $user): ?object
    {
        $roles = $user ? TechnicalAccess::roles($user) : [];
        if (! $user || ! $user->is_active || array_intersect(['terapis', 'psikolog'], $roles) === []) {
            return null;
        }

        $profile = DB::table('practitioner_profiles')->where('user_id', $user->id)->where('credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('verification_status', 'verified')->where('operational_enabled', true)->first();
        $roleProfessions = array_filter([
            in_array('terapis', $roles, true) ? 'OT' : null,
            in_array('psikolog', $roles, true) ? 'PSY' : null,
        ]);

        return $profile && in_array($profile->profession_code, $roleProfessions, true) ? $profile : null;
    }
}
