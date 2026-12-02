<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function assertDisposable(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Notification categories are restricted to opted-in local/test *_provisional databases.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::table('uat_notification_preferences', function (Blueprint $table): void {
            $table->jsonb('categories')->default(DB::raw("'{\"appointments\":true,\"clinical\":true,\"patients\":true,\"administration\":true}'::jsonb"));
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::table('uat_notification_preferences', function (Blueprint $table): void {
            $table->dropColumn('categories');
        });
    }
};
