<?php

return [
    // Local synthetic UAT API only. It stays off unless explicitly enabled and
    // the runtime also passes the isolated PostgreSQL *_provisional guard.
    'uat' => [
        'enabled' => (bool) env('SITARA_PROVISIONAL_UAT_ENABLED', false),
        'synthetic_only' => (bool) env('SITARA_PROVISIONAL_UAT_SYNTHETIC_ONLY', false),
    ],
    // Empty by default: no clinic hours, resource calendars, or capacity is inferred.
    'availability' => [
        'configured' => false,
        'weekly_windows' => [],
        'timezone' => null,
    ],
    'booking' => [
        'default_duration_minutes' => null,
        'default_buffer_minutes' => 0,
        'maximum_duration_minutes' => 1440,
        'maximum_buffer_minutes' => 1440,
    ],
    'capacity' => [
        'configured' => false,
        'per_practitioner_slot' => null,
        'per_resource_slot' => null,
    ],
];
