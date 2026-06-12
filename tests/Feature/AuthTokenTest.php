<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_issue_api_token(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'assessment-client',
        ])
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
            'device_name' => 'assessment-client',
        ])->assertUnprocessable();
    }
}
