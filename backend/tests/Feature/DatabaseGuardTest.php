<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseGuardTest extends TestCase
{
    public function test_test_suite_never_uses_the_development_database(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }
}
