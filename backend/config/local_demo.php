<?php

return [
    // Explicit local-only opt-in. Never a canonical clinical role mapping.
    'enabled' => (bool) env('SITARA_LOCAL_DEMO', false),
    // Staging role routing exposes synthetic preview shells only. It grants no
    // API permissions and does not enable clinical document persistence.
    'staging_role_workspaces' => (bool) env('SITARA_STAGING_ROLE_WORKSPACES', false),
    'accounts' => [
        'admin@jmc.id' => 'admin',
        'terapis@jmc.id' => 'tka',
        'psikolog@jmc.id' => 'psychologist',
        'admin@sitara.test' => 'admin',
        'terapis@sitara.test' => 'tka',
        'psikolog@sitara.test' => 'psychologist',
    ],
];
