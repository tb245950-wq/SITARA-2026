<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_document_templates', function (Blueprint $table) {
            $table->id();
            // Nullable until provisional codes are reconciled with the approved JMC catalogue.
            $table->string('code', 64)->nullable()->unique();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('patient_category', 20)->nullable();
            $table->string('service_category', 60)->nullable();
            $table->string('mapping_status', 20)->default('candidate');
            $table->string('approval_status', 20)->default('unapproved');
            $table->string('status', 20)->default('draft');
            $table->text('source_reference')->nullable();
            $table->string('owner_candidate', 120)->nullable();
            $table->timestampsTz(6);
            $table->index(['status', 'approval_status', 'mapping_status'], 'clinical_templates_publication_idx');
        });

        DB::statement("ALTER TABLE clinical_document_templates ADD CONSTRAINT clinical_templates_mapping_status_check CHECK (mapping_status IN ('candidate', 'confirmed', 'unavailable'))");
        DB::statement("ALTER TABLE clinical_document_templates ADD CONSTRAINT clinical_templates_approval_status_check CHECK (approval_status IN ('unapproved', 'approved', 'withdrawn'))");
        DB::statement("ALTER TABLE clinical_document_templates ADD CONSTRAINT clinical_templates_status_check CHECK (status IN ('draft', 'active', 'retired'))");
        DB::statement("ALTER TABLE clinical_document_templates ADD CONSTRAINT clinical_templates_activation_check CHECK (status <> 'active' OR (approval_status = 'approved' AND mapping_status = 'confirmed'))");

        Schema::create('template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_document_template_id')
                ->constrained('clinical_document_templates')
                ->restrictOnDelete();
            $table->string('version', 50);
            $table->jsonb('definition');
            $table->jsonb('validation_schema');
            $table->text('source_reference')->nullable();
            $table->char('source_sha256', 64)->nullable();
            $table->string('approval_status', 20)->default('unapproved');
            $table->string('status', 20)->default('draft');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->unique(['clinical_document_template_id', 'version'], 'template_versions_template_version_unique');
            $table->index(['status', 'approval_status'], 'template_versions_publication_idx');
            $table->index('approved_by_user_id', 'template_versions_approved_by_idx');
        });

        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_approval_status_check CHECK (approval_status IN ('unapproved', 'approved', 'withdrawn'))");
        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_status_check CHECK (status IN ('draft', 'active', 'superseded', 'withdrawn'))");
        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_definition_object_check CHECK (jsonb_typeof(definition) = 'object' AND jsonb_typeof(validation_schema) = 'object')");
        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_source_sha256_check CHECK (source_sha256 IS NULL OR source_sha256 ~ '^[0-9a-f]{64}$')");
        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_approval_evidence_check CHECK (approval_status <> 'approved' OR (approved_by_user_id IS NOT NULL AND approved_at IS NOT NULL AND source_reference IS NOT NULL AND btrim(source_reference) <> '' AND source_sha256 IS NOT NULL))");
        DB::statement("ALTER TABLE template_versions ADD CONSTRAINT template_versions_activation_check CHECK (status <> 'active' OR approval_status = 'approved')");
    }

    public function down(): void
    {
        Schema::dropIfExists('template_versions');
        Schema::dropIfExists('clinical_document_templates');
    }
};
