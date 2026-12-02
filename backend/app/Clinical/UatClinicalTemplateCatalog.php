<?php

namespace App\Clinical;

use Illuminate\Support\Facades\DB;

/** Synthetic, non-restricted document templates used only by the isolated exploratory UAT workspace. */
final class UatClinicalTemplateCatalog
{
    /** @return list<array{code:string,name:string,kind:string,sections:list<string>,field_schema:array<string,array<string,mixed>>}> */
    public static function definitions(): array
    {
        return [
            [
                'code' => 'UAT-THERAPY-EVALUATION', 'name' => 'Synthetic Therapy Evaluation Draft', 'kind' => 'therapy_evaluation',
                'sections' => ['Evaluation'],
                'field_schema' => [
                    'assessment_period_start' => ['label' => 'Evaluation period start', 'type' => 'date', 'required' => true, 'section' => 'Evaluation'],
                    'assessment_period_end' => ['label' => 'Evaluation period end', 'type' => 'date', 'required' => true, 'section' => 'Evaluation'],
                    'baseline_summary' => ['label' => 'Synthetic baseline summary', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Evaluation'],
                    'functional_strengths' => ['label' => 'Functional strengths', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Evaluation'],
                    'progress_summary' => ['label' => 'Progress since baseline', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Evaluation'],
                    'barriers_summary' => ['label' => 'Barriers or support needs', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 1500, 'section' => 'Evaluation'],
                    'next_plan' => ['label' => 'Draft plan for review', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1500, 'section' => 'Evaluation'],
                ],
            ],
            [
                'code' => 'UAT-THERAPY-PROGRESS', 'name' => 'Synthetic Daily Progress Draft', 'kind' => 'therapy_daily_progress',
                'sections' => ['Progress'],
                'field_schema' => [
                    'session_focus' => ['label' => 'Session focus', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1000, 'section' => 'Progress'],
                    'intervention_summary' => ['label' => 'Intervention summary', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Progress'],
                    'patient_response' => ['label' => 'Synthetic response observed', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Progress'],
                    'progress_marker' => ['label' => 'Progress marker', 'type' => 'select', 'options' => ['Meningkat', 'Stabil', 'Perlu ditinjau'], 'required' => true, 'section' => 'Progress'],
                    'next_step' => ['label' => 'Next step draft', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 1200, 'section' => 'Progress'],
                ],
            ],
            [
                'code' => 'UAT-PSYCHOLOGY-OBSERVATION', 'name' => 'Synthetic Psychology Observation Draft', 'kind' => 'psychology_observation',
                'sections' => ['Observation'],
                'field_schema' => [
                    'examination_context' => ['label' => 'Synthetic examination context', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1500, 'section' => 'Observation'],
                    'observed_behavior' => ['label' => 'Behavioral observation', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2500, 'section' => 'Observation'],
                    'environmental_context' => ['label' => 'Environmental context', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 1500, 'section' => 'Observation'],
                    'follow_up_draft' => ['label' => 'Follow-up draft', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1500, 'section' => 'Observation'],
                ],
            ],
            [
                'code' => 'UAT-PSYCHOLOGY-PROGRESS', 'name' => 'Synthetic Psychology Progress Draft', 'kind' => 'psychology_progress_draft',
                'sections' => ['Progress'],
                'field_schema' => [
                    'progress_period' => ['label' => 'Progress period', 'type' => 'text', 'required' => true, 'max_length' => 120, 'section' => 'Progress'],
                    'focus_summary' => ['label' => 'Support focus (synthetic)', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1800, 'section' => 'Progress'],
                    'observed_change' => ['label' => 'Observed change', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Progress'],
                    'participant_response' => ['label' => 'Synthetic participant response', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1600, 'section' => 'Progress'],
                    'next_review_draft' => ['label' => 'Next review draft', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1200, 'section' => 'Progress'],
                ],
            ],
            [
                'code' => 'UAT-PSYCHOLOGY-CASE', 'name' => 'Synthetic Psychology Case Draft', 'kind' => 'psychology_case_draft',
                'sections' => ['Case draft'],
                'field_schema' => [
                    'examination_context' => ['label' => 'Examination context', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1500, 'section' => 'Case draft'],
                    'observations' => ['label' => 'Behavioral observations', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2500, 'section' => 'Case draft'],
                    'formulation_draft' => ['label' => 'Formulation draft for professional review', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2500, 'section' => 'Case draft'],
                    'safety_observation' => ['label' => 'Safety observation (synthetic)', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 1200, 'section' => 'Case draft'],
                    'recommendations_draft' => ['label' => 'Recommendations draft', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1800, 'section' => 'Case draft'],
                ],
            ],
            [
                'code' => 'UAT-PSYCHOLOGY-REFERRAL', 'name' => 'Synthetic Referral Draft', 'kind' => 'psychology_referral_draft',
                'sections' => ['Referral draft'],
                'field_schema' => [
                    'referral_purpose' => ['label' => 'Referral purpose', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1200, 'section' => 'Referral draft'],
                    'summary_for_referrer' => ['label' => 'Summary for receiving professional', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000, 'section' => 'Referral draft'],
                    'requested_follow_up' => ['label' => 'Requested follow-up', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 1200, 'section' => 'Referral draft'],
                ],
            ],
        ];
    }

    public function sync(int $actorId): int
    {
        $created = 0;
        foreach (self::definitions() as $definition) {
            $template = DB::table('clinical_document_templates')->where('code', $definition['code'])->first();
            if (! $template) {
                $templateId = DB::table('clinical_document_templates')->insertGetId([
                    'code' => $definition['code'], 'name' => $definition['name'],
                    'description' => 'Synthetic-only exploratory draft. Not a canonical clinical form and not for clinical use.',
                    'patient_category' => 'any', 'service_category' => 'SYN-UAT-OT', 'mapping_status' => 'confirmed',
                    'approval_status' => 'approved', 'status' => 'active',
                    'source_reference' => 'Synthetic UAT template catalog; no external or restricted instrument content.',
                    'owner_candidate' => 'Synthetic UAT fixture', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $template = (object) ['id' => $templateId];
                $created++;
            }
            if (DB::table('template_versions')->where('clinical_document_template_id', $template->id)->where('version', 'uat-1')->exists()) {
                continue;
            }
            $documentDefinition = ['sections' => $definition['sections'], 'field_order' => array_keys($definition['field_schema']),
                'field_schema' => $definition['field_schema']];
            $source = json_encode($documentDefinition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            DB::table('template_versions')->insert([
                'clinical_document_template_id' => $template->id, 'version' => 'uat-1',
                'definition' => $source, 'validation_schema' => json_encode(['synthetic_uat_only' => true], JSON_THROW_ON_ERROR),
                'source_reference' => 'Synthetic UAT template catalog; no external or restricted instrument content.',
                'source_sha256' => hash('sha256', $source), 'approval_status' => 'approved', 'status' => 'active',
                'approved_by_user_id' => $actorId, 'approved_at' => now(), 'created_at' => now(),
            ]);
        }

        return $created;
    }
}
