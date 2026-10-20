<?php

namespace Tests\Unit;

use App\Foundation\HealthReport;
use PHPUnit\Framework\TestCase;

final class HealthReportTest extends TestCase
{
    public function test_all_dependencies_must_be_healthy(): void
    {
        $report = new HealthReport(['postgres' => true, 'redis' => true]);
        $this->assertTrue($report->healthy());
        $this->assertSame(200, $report->statusCode());
        $this->assertSame('ok', $report->toArray()['status']);
    }

    public function test_partial_or_empty_checks_cannot_claim_readiness(): void
    {
        foreach ([[], ['postgres' => false, 'redis' => true], ['postgres' => true, 'redis' => false]] as $checks) {
            $report = new HealthReport($checks);
            $this->assertFalse($report->healthy());
            $this->assertSame(503, $report->statusCode());
            $this->assertSame('degraded', $report->toArray()['status']);
        }
    }
}
