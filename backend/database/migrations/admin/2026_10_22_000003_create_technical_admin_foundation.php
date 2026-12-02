<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->default('');
            $table->boolean('is_active')->default(true)->index();
        });
        Schema::create('technical_roles', function (Blueprint $table) {
            $table->string('code', 50)->primary();
            $table->string('label', 100);
            $table->json('permissions');
        });
        Schema::create('technical_user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_code', 50);
            $table->foreign('role_code')->references('code')->on('technical_roles');
            $table->primary(['user_id', 'role_code']);
        });
        Schema::create('service_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });
        Schema::create('administrative_audit_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('action', 50);
            $table->string('entity', 30);
            $table->unsignedBigInteger('entity_id');
            $table->json('changes');
            $table->timestampTz('created_at')->useCurrent()->index();
        });
        foreach (TechnicalAccess::ROLES as $code => $label) {
            DB::table('technical_roles')->insert(['code' => $code, 'label' => $label,
                'permissions' => json_encode(TechnicalAccess::defaults($code))]);
        }
        foreach (['PSY' => 'Psychology', 'OT' => 'Occupational Therapy', 'ST' => 'Speech Therapy', 'BT' => 'Behavioral Therapy', 'PT' => 'Pedagogy Therapy'] as $code => $name) {
            DB::table('service_catalog')->insert(['code' => $code, 'name' => $name, 'description' => null,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('administrative_audit_events');
        Schema::dropIfExists('service_catalog');
        Schema::dropIfExists('technical_user_roles');
        Schema::dropIfExists('technical_roles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropColumn(['name', 'is_active']);
        });
    }
};
