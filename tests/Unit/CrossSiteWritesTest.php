<?php

namespace Tests\Unit;

use App\Http\Middleware\CrossSiteWrites;
use Tests\TestCase;

class CrossSiteWritesTest extends TestCase
{
    public function test_origins_are_matched_on_host_and_port_only(): void
    {
        foreach ([
            ['http://localhost:8000', 'localhost:8000'],
            ['https://todo.example', 'todo.example'],
        ] as [$origin, $host]) {
            $this->assertFalse(
                CrossSiteWrites::isForeignOrigin($origin, $host),
                "isForeignOrigin('{$origin}', '{$host}') says foreign, want same",
            );
        }
    }

    public function test_other_hosts_and_opaque_origins_are_foreign(): void
    {
        foreach ([
            ['https://evil.example', 'todo.example'],
            ['http://localhost:9000', 'localhost:8000'],
            ['null', 'todo.example'],
            ['https://todo.example', ''],
        ] as [$origin, $host]) {
            $this->assertTrue(
                CrossSiteWrites::isForeignOrigin($origin, $host),
                "isForeignOrigin('{$origin}', '{$host}') says same, want foreign",
            );
        }
    }
}
