<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Storefront tests were written against the English copy. The shop itself opens in Arabic.
        $this->withSession(['locale' => 'en']);
    }
}
