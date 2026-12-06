<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $connection = getenv('DB_CONNECTION') ?: '';
        $database = getenv('DB_DATABASE') ?: '';

        if ($connection !== 'mysql' || ! str_ends_with(strtolower($database), '_test')) {
            throw new RuntimeException(
                'Tests are locked to MySQL and a dedicated database whose name ends with _test. Refusing to boot Laravel against any other database.'
            );
        }

        parent::setUp();
    }
}
