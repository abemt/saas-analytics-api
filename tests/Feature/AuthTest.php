<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_for_valid_credentials(): void
    {
        User::factory()->create(['email' => 'demo@abemt.dev']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'demo@abemt.dev',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user' => ['name', 'email']]);
    }

    public function test_login_rejects_wrong_password(): void
    {
        User::factory()->create(['email' => 'demo@abemt.dev']);

        $this->postJson('/api/auth/login', [
            'email' => 'demo@abemt.dev',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    public function test_stats_endpoints_require_authentication(): void
    {
        $this->getJson('/api/stats/overview')->assertUnauthorized();
        $this->getJson('/api/stats/activity')->assertUnauthorized();
        $this->getJson('/api/projects/stats')->assertUnauthorized();
        $this->getJson('/api/activities')->assertUnauthorized();
    }
}
