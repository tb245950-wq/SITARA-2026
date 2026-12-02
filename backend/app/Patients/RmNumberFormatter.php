<?php

namespace App\Patients;

interface RmNumberFormatter
{
    public function format(int $sequence): string;
}
