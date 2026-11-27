<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas borran y recrean la base: nunca correrlas contra una base real.
        $base = config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with((string) $base, '_test')) {
            throw new RuntimeException("Las pruebas solo corren en una base terminada en _test (actual: {$base}).");
        }
    }
}
