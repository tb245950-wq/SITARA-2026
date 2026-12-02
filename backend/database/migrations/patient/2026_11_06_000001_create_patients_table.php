<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            // Identity and demographic fields remain absent until an approved field dictionary exists.
            $table->timestampsTz(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
