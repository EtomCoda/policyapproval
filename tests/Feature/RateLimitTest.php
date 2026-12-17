<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Deterministic limits regardless of the developer's .env.
        $_ENV['THROTTLE_MAX_REQUESTS'] = '10';
        $_SERVER['THROTTLE_MAX_REQUESTS'] = '10';
        putenv('THROTTLE_MAX_REQUESTS=10');
        $_ENV['API_THROTTLE_MAX_REQUESTS'] = '120';
        $_SERVER['API_THROTTLE_MAX_REQUESTS'] = '120';
        putenv('API_THROTTLE_MAX_REQUESTS=120');
    }

    public function test_login_attempts_are_throttled_per_email_not_per_ip(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'target@example.test',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'target@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);

        // A different account from the same IP is not locked out.
        $this->postJson('/api/auth/login', [
            'email' => 'someone-else@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_public_department_reads_are_not_under_the_credential_limiter(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->getJson('/api/departments')->assertOk();
        }
    }
}
