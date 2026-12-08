<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Feature tests: API rate limiting (backend enhancement doc 03, A4/A5).
 *
 * - POST /api/login   → 5 requests/minute, then 429
 * - Authenticated API → 60 requests/minute, then 429
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        RateLimiter::clear('login'); // isolate per-test hit counts
    }

    public function test_login_is_limited_to_five_attempts_per_minute(): void
    {
        $user = $this->makeMember(['username' => 'ratelimit_user', 'email' => 'ratelimit@test.local']);

        // 5 attempts are allowed (they fail with 401, but are not throttled)...
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'login'    => 'ratelimit_user',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        // ...the 6th within the same minute is rejected with 429.
        $this->postJson('/api/login', [
            'login'    => 'ratelimit_user',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_authenticated_api_is_limited_to_sixty_requests_per_minute(): void
    {
        $member = $this->makeMember();

        // 60 requests are fine...
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($member, 'sanctum')
                ->getJson('/api/feeds')
                ->assertOk();
        }

        // ...the 61st within the same minute is throttled.
        $this->actingAs($member, 'sanctum')
            ->getJson('/api/feeds')
            ->assertStatus(429);
    }
}
