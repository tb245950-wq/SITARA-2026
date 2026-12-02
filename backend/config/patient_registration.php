<?php

return [
    // Closed by default until JMC RM format and mandatory identity fields are configured.
    'confirmation_enabled' => env('SITARA_REGISTRATION_CONFIRMATION_ENABLED', false),
    'identity_fields_approved' => env('SITARA_PATIENT_IDENTITY_FIELDS_APPROVED', false),
    'required_identity_fields' => array_values(array_filter(explode(',', (string) env('SITARA_PATIENT_REQUIRED_IDENTITY_FIELDS', '')))),
    'rm_format_approved' => env('SITARA_RM_FORMAT_APPROVED', false),
    'rm_format' => env('SITARA_RM_FORMAT', ''),
];
