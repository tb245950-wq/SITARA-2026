<?php

namespace App\Foundation;

final readonly class HealthReport
{
    /** @param array<string, bool> $checks */
    public function __construct(public array $checks) {}

    public function healthy(): bool
    {
        return $this->checks !== [] && ! in_array(false, $this->checks, true);
    }

    public function statusCode(): int
    {
        return $this->healthy() ? 200 : 503;
    }

    public function toArray(): array
    {
        return [
            'service' => 'sitara-api',
            'status' => $this->healthy() ? 'ok' : 'degraded',
            'checks' => array_map(fn (bool $ok) => $ok ? 'ok' : 'failed', $this->checks),
        ];
    }
}
