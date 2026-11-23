<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // the built CSS and JS are not part of the tests
        $this->withoutVite();
        config(['services.console.url' => 'http://console.test/console/v1', 'services.console.key' => 'test-service-key']);
    }
}
