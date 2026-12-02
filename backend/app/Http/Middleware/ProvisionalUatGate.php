<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Strict runtime boundary for synthetic operational UAT routes. */
final class ProvisionalUatGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        abort_unless(app()->environment(['testing', 'local'])
            && config('database.connections.'.$connection.'.driver') === 'pgsql'
            && (bool) config('provisional_operations.uat.enabled')
            && (bool) config('provisional_operations.uat.synthetic_only')
            && (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            && str_ends_with($database, '_provisional'), 404);

        return $next($request);
    }
}
