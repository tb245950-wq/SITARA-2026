<?php

namespace App\Clinical;

use App\ClinicalForms\FormSchemaValidator;
use App\Models\Clinical\ClinicalDocument;
use App\Models\Clinical\ClinicalDocumentAuditEvent;
use App\Models\Clinical\ClinicalDocumentVersion;
use App\Models\ClinicalDocumentTemplate;
use App\Models\Operations\Appointment;
use App\Models\Operations\PatientPractitionerAssignment;
use App\Models\Operations\PractitionerProfile;
use App\Models\TemplateVersion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Isolated provisional clinical document lifecycle for synthetic UAT only. */
final class ClinicalDraftService
{
    public function create(int $patientId, ?int $appointmentId, int $profileId, int $templateVersionId, string $kind,
        array $content, int $actorId, string $consentScope): ClinicalDocument
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }

        return DB::transaction(function () use ($patientId, $appointmentId, $profileId, $templateVersionId, $kind, $content, $actorId, $consentScope): ClinicalDocument {
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $patientId)->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
            $appointment = $appointmentId ? Appointment::query()->whereKey($appointmentId)->where('patient_id', $patientId)
                ->where('practitioner_profile_id', $profileId)->first() : null;
            abort_unless($appointmentId === null || $appointment, 404);
            $assignment = PatientPractitionerAssignment::query()->where('patient_id', $patientId)
                ->where('practitioner_profile_id', $profileId)->where('status', 'active')
                ->when($appointment, fn ($query) => $query->whereKey($appointment->assignment_id)->where('service_id', $appointment->service_id))
                ->lockForUpdate()->first();
            abort_unless($assignment && $assignment->effective_from <= now()->toDateString()
                && (! $assignment->effective_to || $assignment->effective_to >= now()->toDateString()), 403);
            $profile = PractitionerProfile::query()->whereKey($profileId)->first();
            abort_unless($profile && (int) $profile->user_id === $actorId
                && $profile->credential_reference === 'SYNTHETIC-UAT-ONLY'
                && $profile->verification_status === 'verified' && $profile->operational_enabled, 403);
            abort_unless(DB::table('service_catalog')->where('id', $assignment->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 403);
            $enrollment = DB::table('patient_service_enrollments')->where('patient_id', $patientId)
                ->where('service_id', $assignment->service_id)->where('status', 'active')
                ->where('effective_from', '<=', now()->toDateString())
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', now()->toDateString()))
                ->lockForUpdate()->exists();
            abort_unless($enrollment, 403);
            if ($appointmentId !== null) {
                $appointment = Appointment::query()->whereKey($appointmentId)->where('patient_id', $patientId)
                    ->where('service_id', $assignment->service_id)->where('practitioner_profile_id', $profileId)
                    ->where('assignment_id', $assignment->id)->first();
                abort_unless($appointment, 403);
            }
            $version = TemplateVersion::query()->whereKey($templateVersionId)->first();
            $template = $version ? ClinicalDocumentTemplate::query()->whereKey($version->clinical_document_template_id)->first() : null;
            abort_unless($version && $template && $template->code !== 'FORM-015', 403);
            try {
                $errors = app(FormSchemaValidator::class)->validatePublishedVersion($template, $version, $content);
            } catch (\DomainException|\InvalidArgumentException) {
                abort(403);
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
            $consent = DB::table('patient_consents')->where('patient_id', $patientId)->where('scope_code', $consentScope)
                ->where('status', 'granted')->whereNull('withdrawn_at')->where('effective_at', '<=', now())->lockForUpdate()->first();
            if (! $consent) {
                throw ValidationException::withMessages(['consent' => 'Current consent evidence is required for this provisional draft.']);
            }

            $document = ClinicalDocument::query()->create([
                'patient_id' => $patientId, 'appointment_id' => $appointmentId,
                'practitioner_profile_id' => $profileId, 'template_version_id' => $templateVersionId,
                'consent_id' => $consent->id, 'document_kind' => $kind, 'status' => 'draft', 'current_version' => 1,
            ]);
            $encoded = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $version = ClinicalDocumentVersion::query()->create([
                'clinical_document_id' => $document->id, 'version_number' => 1, 'author_profile_id' => $profileId,
                'content' => $content, 'content_sha256' => hash('sha256', $encoded), 'lifecycle_state' => 'draft',
            ]);
            ClinicalDocumentAuditEvent::query()->create([
                'clinical_document_id' => $document->id, 'clinical_document_version_id' => $version->id,
                'actor_id' => $actorId, 'event_type' => 'draft_created', 'result' => 'success',
                'occurred_at' => CarbonImmutable::now(), 'retention_class' => 'provisional_unset',
            ]);

            return $document;
        });
    }

    public function updateDraft(int $documentId, int $actorId, array $content,
        string $eventType = 'draft_version_created', ?string $reason = 'Synthetic UAT draft revision'): ClinicalDocument
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }

        return DB::transaction(function () use ($documentId, $actorId, $content, $eventType, $reason): ClinicalDocument {
            $document = ClinicalDocument::query()->whereKey($documentId)->lockForUpdate()->firstOrFail();
            abort_unless($document->status === 'draft', 409, 'Only unsigned draft documents can be edited.');
            $profile = PractitionerProfile::query()->whereKey($document->practitioner_profile_id)->first();
            abort_unless($profile && (int) $profile->user_id === $actorId && $profile->credential_reference === 'SYNTHETIC-UAT-ONLY'
                && $profile->verification_status === 'verified' && $profile->operational_enabled, 404);
            $appointment = $document->appointment_id ? Appointment::query()->whereKey($document->appointment_id)
                ->where('patient_id', $document->patient_id)->where('practitioner_profile_id', $profile->id)->first() : null;
            abort_unless($appointment, 404);
            $assignment = PatientPractitionerAssignment::query()->where('id', $appointment->assignment_id)->where('patient_id', $document->patient_id)
                ->where('practitioner_profile_id', $profile->id)->where('service_id', $appointment->service_id)
                ->where('status', 'active')->whereDate('effective_from', '<=', now()->toDateString())
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', now()->toDateString()))
                ->lockForUpdate()->first();
            abort_unless($assignment, 404);
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $document->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
                && DB::table('service_catalog')->where('id', $assignment->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            $templateVersion = TemplateVersion::query()->whereKey($document->template_version_id)->first();
            $template = $templateVersion ? ClinicalDocumentTemplate::query()->whereKey($templateVersion->clinical_document_template_id)->first() : null;
            abort_unless($template && str_starts_with($template->code, 'UAT-') && $template->status === 'active'
                && $templateVersion->status === 'active' && $document->consent_id, 403);
            $consent = DB::table('patient_consents')->where('id', $document->consent_id)->where('patient_id', $document->patient_id)
                ->where('status', 'granted')->whereNull('withdrawn_at')->where('effective_at', '<=', now())->exists();
            abort_unless($consent, 403, 'Current synthetic consent is required to edit this draft.');
            try {
                $errors = app(FormSchemaValidator::class)->validatePublishedVersion($template, $templateVersion, $content);
            } catch (\DomainException|\InvalidArgumentException) {
                abort(403);
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $number = (int) $document->current_version + 1;
            $previous = ClinicalDocumentVersion::query()->where('clinical_document_id', $document->id)
                ->where('version_number', $document->current_version)->first();
            $encoded = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $version = ClinicalDocumentVersion::query()->create([
                'clinical_document_id' => $document->id, 'version_number' => $number, 'author_profile_id' => $profile->id,
                'content' => $content, 'content_sha256' => hash('sha256', $encoded), 'lifecycle_state' => 'draft',
                'amends_version' => $previous?->amends_version,
            ]);
            $document->forceFill(['current_version' => $number])->save();
            ClinicalDocumentAuditEvent::query()->create([
                'clinical_document_id' => $document->id, 'clinical_document_version_id' => $version->id,
                'actor_id' => $actorId, 'event_type' => $eventType, 'result' => 'success',
                'reason' => $reason, 'occurred_at' => CarbonImmutable::now(), 'retention_class' => 'provisional_unset',
            ]);

            return $document->fresh();
        });
    }

    public function restoreDraftVersion(int $documentId, int $versionNumber, int $actorId): ClinicalDocument
    {
        return DB::transaction(function () use ($documentId, $versionNumber, $actorId): ClinicalDocument {
            $document = ClinicalDocument::query()->whereKey($documentId)->lockForUpdate()->firstOrFail();
            abort_unless($document->status === 'draft', 409, 'Only unsigned draft documents can be restored.');
            $profile = PractitionerProfile::query()->whereKey($document->practitioner_profile_id)->first();
            abort_unless($profile && (int) $profile->user_id === $actorId && $profile->verification_status === 'verified'
                && $profile->operational_enabled, 404);
            $version = ClinicalDocumentVersion::query()->where('clinical_document_id', $document->id)
                ->where('version_number', $versionNumber)->firstOrFail();
            $content = is_array($version->content) ? $version->content : json_decode((string) $version->content, true);
            abort_unless(is_array($content), 422, 'The selected draft version is invalid.');

            return $this->updateDraft($document->id, $actorId, $content, 'draft_version_restored',
                'Restored from synthetic draft version '.$versionNumber);
        });
    }

    public function simulateSignature(int $documentId, int $actorId, int $expectedVersion, bool $confirmed): ClinicalDocument
    {
        $this->assertProvisionalEnvironment();
        abort_unless($confirmed, 422, 'Explicit confirmation is required for the UAT signature simulation.');

        return DB::transaction(function () use ($documentId, $actorId, $expectedVersion): ClinicalDocument {
            $document = ClinicalDocument::query()->whereKey($documentId)->lockForUpdate()->firstOrFail();
            abort_unless($document->status === 'draft', 409, 'Only a draft can be signed in the UAT simulation.');
            abort_unless((int) $document->current_version === $expectedVersion, 409, 'The draft changed; reload before signing.');
            $profile = $this->assertCurrentWriter($document, $actorId);
            $current = ClinicalDocumentVersion::query()->where('clinical_document_id', $document->id)
                ->where('version_number', $expectedVersion)->firstOrFail();
            abort_unless($current->lifecycle_state === 'draft', 409, 'The selected document version is not an unsigned draft.');
            $content = is_array($current->content) ? $current->content : json_decode((string) $current->content, true);
            abort_unless(is_array($content), 422, 'The selected draft version is invalid.');

            $number = $expectedVersion + 1;
            $signedAt = CarbonImmutable::now();
            $version = ClinicalDocumentVersion::query()->create([
                'clinical_document_id' => $document->id, 'version_number' => $number, 'author_profile_id' => $profile->id,
                'content' => $content, 'content_sha256' => $current->content_sha256, 'lifecycle_state' => 'uat_signed',
                'signed_at' => $signedAt, 'signed_by' => $actorId, 'amends_version' => $current->amends_version,
            ]);
            $document->forceFill(['current_version' => $number, 'status' => 'signed'])->save();
            ClinicalDocumentAuditEvent::query()->create([
                'clinical_document_id' => $document->id, 'clinical_document_version_id' => $version->id,
                'actor_id' => $actorId, 'event_type' => 'uat_signature_simulated', 'result' => 'success',
                'reason' => 'Synthetic UAT signature simulation; not a professional or legal signature.',
                'occurred_at' => $signedAt, 'retention_class' => 'provisional_unset',
            ]);

            return $document->fresh();
        });
    }

    public function createAmendmentDraft(int $documentId, int $actorId, int $expectedVersion, string $reason, array $content): ClinicalDocument
    {
        $this->assertProvisionalEnvironment();

        return DB::transaction(function () use ($documentId, $actorId, $expectedVersion, $reason, $content): ClinicalDocument {
            $document = ClinicalDocument::query()->whereKey($documentId)->lockForUpdate()->firstOrFail();
            abort_unless($document->status === 'signed', 409, 'Only a signed document can be amended.');
            abort_unless((int) $document->current_version === $expectedVersion, 409, 'The signed document changed; reload before amending.');
            $profile = $this->assertCurrentWriter($document, $actorId);
            $signed = ClinicalDocumentVersion::query()->where('clinical_document_id', $document->id)
                ->where('version_number', $expectedVersion)->firstOrFail();
            abort_unless($signed->lifecycle_state === 'uat_signed', 409, 'The current version is not signed by the UAT simulation.');
            $templateVersion = TemplateVersion::query()->whereKey($document->template_version_id)->first();
            $template = $templateVersion ? ClinicalDocumentTemplate::query()->whereKey($templateVersion->clinical_document_template_id)->first() : null;
            abort_unless($template && str_starts_with($template->code, 'UAT-') && $template->status === 'active'
                && $templateVersion->status === 'active', 403);
            try {
                $errors = app(FormSchemaValidator::class)->validatePublishedVersion($template, $templateVersion, $content);
            } catch (\DomainException|\InvalidArgumentException) {
                abort(403);
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
            $consent = DB::table('patient_consents')->where('id', $document->consent_id)->where('patient_id', $document->patient_id)
                ->where('status', 'granted')->whereNull('withdrawn_at')->where('effective_at', '<=', now())->exists();
            abort_unless($consent, 403, 'Current synthetic consent is required to amend this draft.');

            $number = $expectedVersion + 1;
            $encoded = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $version = ClinicalDocumentVersion::query()->create([
                'clinical_document_id' => $document->id, 'version_number' => $number, 'author_profile_id' => $profile->id,
                'content' => $content, 'content_sha256' => hash('sha256', $encoded), 'lifecycle_state' => 'draft',
                'amendment_reason' => $reason, 'amends_version' => $expectedVersion,
            ]);
            $document->forceFill(['current_version' => $number, 'status' => 'draft'])->save();
            ClinicalDocumentAuditEvent::query()->create([
                'clinical_document_id' => $document->id, 'clinical_document_version_id' => $version->id,
                'actor_id' => $actorId, 'event_type' => 'amendment_draft_created', 'result' => 'success',
                'reason' => $reason, 'occurred_at' => CarbonImmutable::now(), 'retention_class' => 'provisional_unset',
            ]);

            return $document->fresh();
        });
    }

    private function assertCurrentWriter(ClinicalDocument $document, int $actorId): PractitionerProfile
    {
        $profile = PractitionerProfile::query()->whereKey($document->practitioner_profile_id)->first();
        abort_unless($profile && (int) $profile->user_id === $actorId && $profile->credential_reference === 'SYNTHETIC-UAT-ONLY'
            && $profile->verification_status === 'verified' && $profile->operational_enabled, 404);
        $appointment = $document->appointment_id ? Appointment::query()->whereKey($document->appointment_id)
            ->where('patient_id', $document->patient_id)->where('practitioner_profile_id', $profile->id)->first() : null;
        abort_unless($appointment, 404);
        $assignment = PatientPractitionerAssignment::query()->whereKey($appointment->assignment_id)
            ->where('patient_id', $document->patient_id)->where('practitioner_profile_id', $profile->id)
            ->where('service_id', $appointment->service_id)->where('status', 'active')
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', now()->toDateString()))
            ->exists();
        abort_unless($assignment, 403, 'The current practitioner assignment is required.');
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $document->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
            && DB::table('service_catalog')->where('id', $appointment->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 403);
        $consent = DB::table('patient_consents')->where('id', $document->consent_id)->where('patient_id', $document->patient_id)
            ->where('status', 'granted')->whereNull('withdrawn_at')->where('effective_at', '<=', now())->exists();
        abort_unless($consent, 403, 'Current synthetic consent is required.');

        return $profile;
    }

    private function assertProvisionalEnvironment(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        abort_unless(app()->environment(['testing', 'local']) && (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            && str_ends_with($database, '_provisional'), 404);
    }
}
