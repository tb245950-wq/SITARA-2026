<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

final class RequireCsrfToken extends PreventRequestForgery
{
    protected function hasValidOrigin($request)
    {
        return false;
    }
}
