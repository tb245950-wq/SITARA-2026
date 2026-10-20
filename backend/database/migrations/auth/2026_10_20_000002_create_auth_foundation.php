<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('password');
            $table->jsonb('permissions')->default('[]');
            $table->timestampsTz();
        });
        Schema::create('security_audit_events', function (Blueprint $table) {
            $table->id();
            $table->string('event', 32);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestampTz('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_audit_events');
        Schema::dropIfExists('users');
    }
};
