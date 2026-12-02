<?php

namespace App\Patients;

/**
 * Application boundary for selecting a No. RM.
 *
 * No concrete generator is provided until the approved RM format and allocator
 * rules are defined. Database uniqueness remains the final collision guard.
 */
interface MedicalRecordNumberGenerator
{
    public function next(): string;
}
