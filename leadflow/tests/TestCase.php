<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Test runs must not write into the real audit log.
        config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
    }
}
