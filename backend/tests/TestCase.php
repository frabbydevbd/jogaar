<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sanctum only starts a session for requests it recognizes as coming
     * from a stateful frontend (via Origin/Referer, matched against
     * SANCTUM_STATEFUL_DOMAINS) — see EnsureFrontendRequestsAreStateful.
     * Test requests carry no browser headers by default, so every test
     * simulates the public frontend's origin unless it overrides this.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:3000');
    }
}
