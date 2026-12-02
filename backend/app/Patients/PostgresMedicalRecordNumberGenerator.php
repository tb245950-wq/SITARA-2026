<?php

namespace App\Patients;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PostgresMedicalRecordNumberGenerator implements MedicalRecordNumberGenerator
{
    public function __construct(private readonly RmNumberFormatter $formatter) {}

    public function next(): string
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('RM sequence allocation requires PostgreSQL.');
        }
        $sequence = (int) DB::scalar("SELECT nextval('rm_number_sequence')");

        return $this->formatter->format($sequence);
    }
}
