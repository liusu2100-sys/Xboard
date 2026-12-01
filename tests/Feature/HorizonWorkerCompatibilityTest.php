<?php

namespace Tests\Feature;

use Tests\TestCase;

class HorizonWorkerCompatibilityTest extends TestCase
{
    public function test_horizon_worker_can_start_with_the_locked_framework_version(): void
    {
        $this->artisan('horizon:work', [
            'connection' => 'redis',
            '--queue' => 'horizon-compatibility-test',
            '--once' => true,
            '--sleep' => 0,
        ])->assertExitCode(0);
    }
}
