<?php

return [
    // Absent on legacy/shared/staging images: CLI role bootstrap must fail closed.
    'target' => env('SITARA_DEPLOYMENT_TARGET'),
    'compose_project' => env('SITARA_COMPOSE_PROJECT'),
    'postgres_system_identifier' => env('SITARA_DEV_PG_SYSTEM_IDENTIFIER'),
];
