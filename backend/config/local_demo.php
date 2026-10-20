<?php

return [
    // Explicit local-only opt-in. Never a canonical clinical role mapping.
    'enabled' => (bool) env('SITARA_LOCAL_DEMO', false),
    'accounts' => [
        'admin.demo@example.invalid' => 'admin',
        'terapis.demo@example.invalid' => 'tka',
        'psikolog.demo@example.invalid' => 'psychologist',
    ],
];
