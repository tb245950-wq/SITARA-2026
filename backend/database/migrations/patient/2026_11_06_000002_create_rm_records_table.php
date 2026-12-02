<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rm_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('rm_number', 30);
            $table->timestampsTz(6);

            $table->unique('patient_id', 'rm_records_patient_id_unique');
            $table->unique('rm_number', 'rm_records_rm_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rm_records');
    }
};
