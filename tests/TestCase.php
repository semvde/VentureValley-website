<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Zo draaien de tests ook zonder dat eerst `npm run build` is uitgevoerd.
        $this->withoutVite();
    }
}
