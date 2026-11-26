<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('login:test@example.com|127.0.0.1');
    }

    public function test_signin_is_throttled_after_too_many_attempts(): void
    {
        $payload = ['email' => 'test@example.com', 'password' => 'salah-password'];
        $limit = (int) config('rate-limit.login');

        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $this->assertNotSame(429, $this->postJson('/api/auth/signin', $payload)->getStatusCode());
        }

        $this->postJson('/api/auth/signin', $payload)->assertStatus(429);
    }

    public function test_global_api_limiter_blocks_excessive_requests(): void
    {
        config(['rate-limit.api' => 3]);

        for ($request = 0; $request < 3; $request++) {
            $this->getJson('/api/auth/session')->assertStatus(401);
        }

        $this->getJson('/api/auth/session')->assertStatus(429);
    }
}
