<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uat_package_catalog', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('name', 120);
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->unsignedSmallInteger('sessions');
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['service_id', 'is_active'], 'uat_package_catalog_service_active_idx');
        });

        Schema::table('uat_therapy_packages', function (Blueprint $table): void {
            $table->foreignId('catalog_id')->nullable()->after('service_id')->constrained('uat_package_catalog')->restrictOnDelete();
        });

        Schema::create('uat_package_admin_events', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 24);
            $table->unsignedBigInteger('entity_id');
            $table->string('event_type', 40);
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->string('reason', 500);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['entity_type', 'entity_id', 'occurred_at'], 'uat_package_admin_events_entity_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uat_package_admin_events');
        Schema::table('uat_therapy_packages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('catalog_id');
        });
        Schema::dropIfExists('uat_package_catalog');
    }
};
