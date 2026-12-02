<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Route and login throttles should not leak between feature tests that
        // reuse synthetic user IDs or the public test IP.
        if (config('cache.default') === 'array') {
            Cache::flush();
        }
    }
}
