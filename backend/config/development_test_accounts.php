<?php

return [
    'enabled' => env('SITARA_ALLOW_TEST_ACCOUNT_PROVISIONING', false),
    'password' => env('SITARA_TEST_ACCOUNT_PASSWORD'),
    'reset_passwords' => env('SITARA_RESET_TEST_ACCOUNT_PASSWORDS', false),
];
