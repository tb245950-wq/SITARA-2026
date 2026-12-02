<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatPackageLedgerEvent extends Model
{
    protected $table = 'uat_package_ledger_events';

    protected $guarded = ['*'];
}
