<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'username' => 'mahasiswa_baru',
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa@test.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_registration_assigns_mahasiswa_and_creates_default_data(): void
    {
        $this->postJson('/api/register', $this->registrationData([
            'email' => 'mahasiswa@widyatama.ac.id',
        ]))
            ->assertCreated()
            ->assertJsonMissingPath('token');

        $user = \App\Models\User::where('username', 'mahasiswa_baru')->firstOrFail();

        $this->assertTrue($user->hasRole('Mahasiswa'));
        $this->assertSame('pending', $user->account_status);
        $this->assertCount(0, $user->tokens);
        $this->assertFalse($user->hasRole('Admin'));
        $this->assertDatabaseHas('folder', [
            'user_id' => $user->id,
            'dir' => '/mahasiswa_baru',
            'status' => 'Mahasiswa',
        ]);
        $this->assertDatabaseHas('users_profile', ['user_id' => $user->id]);
    }

    public function test_registration_assigns_regular_user_for_non_campus_email(): void
    {
        $this->postJson('/api/register', $this->registrationData())->assertCreated();

        $user = \App\Models\User::where('username', 'mahasiswa_baru')->firstOrFail();
        $this->assertTrue($user->hasRole('User'));
        $this->assertFalse($user->hasRole('Mahasiswa'));
    }

    public function test_pending_user_cannot_login_until_approved(): void
    {
        $this->postJson('/api/register', $this->registrationData())->assertCreated();
        $credentials = ['login' => 'mahasiswa@test.local', 'password' => 'password123'];

        $this->postJson('/api/login', $credentials)
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is waiting for admin approval.');

        $user = \App\Models\User::where('email', 'mahasiswa@test.local')->firstOrFail();
        $user->update(['account_status' => 'active', 'approved_at' => now()]);

        $this->postJson('/api/login', $credentials)
            ->assertOk()
            ->assertJsonStructure(['token', 'message', 'user']);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = $this->makeMember(['account_status' => 'suspended']);

        $this->postJson('/api/login', ['login' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been suspended. Please contact an administrator.');
    }

    public function test_registration_requires_password_confirmation(): void
    {
        $this->postJson('/api/register', $this->registrationData([
            'password_confirmation' => 'different123',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'mahasiswa_baru']);
    }

    public function test_logout_revokes_only_the_current_token_and_sets_user_offline(): void
    {
        $user = $this->makeMember(['status' => 'online']);
        $currentToken = $user->createToken('current')->plainTextToken;
        $otherToken = $user->createToken('other')->plainTextToken;
        $otherTokenId = explode('|', $otherToken, 2)[0];

        $this->withHeader('Authorization', 'Bearer ' . $currentToken)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out');

        $this->assertSame('offline', $user->fresh()->status);
        $this->assertNull(PersonalAccessToken::findToken($currentToken));
        $this->assertNotNull(PersonalAccessToken::find($otherTokenId));
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
