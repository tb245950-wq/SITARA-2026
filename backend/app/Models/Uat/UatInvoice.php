<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatInvoice extends Model
{
    protected $table = 'uat_invoices';

    protected $guarded = ['*'];
}
