<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatPaymentSimulation extends Model
{
    protected $table = 'uat_payment_simulations';

    protected $guarded = ['*'];
}
