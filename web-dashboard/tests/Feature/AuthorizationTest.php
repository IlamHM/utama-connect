<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Authorization wiring tests:
 * - Spatie permissions are auto-registered as Gate abilities.
 * - API routes require an authenticated Sanctum token.
 * - The Gate::before rule gives the "Admin" role every ability.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_permission_is_registered_as_gate_ability(): void
    {
        $member = $this->makeMember(); // has view-feeds

        $this->assertTrue($member->can('view-feeds'));
        $this->assertFalse($member->can('edit-forum'));
    }

    public function test_admin_role_passes_any_gate_via_before_rule(): void
    {
        $admin = $this->makeAdmin();

        // Admin has no direct 'edit-forum' grant in our minimal seed -
        // it passes purely through Gate::before (role "Admin").
        $this->assertTrue($admin->can('edit-forum'));
        $this->assertTrue($admin->can('delete-feeds'));
        $this->assertTrue($admin->can('some-random-ability'));
    }

    public function test_api_rejects_unauthenticated_requests(): void
    {
        $this->getJson('/api/feeds')->assertStatus(401);
        $this->getJson('/api/forum')->assertStatus(401);
    }

    public function test_profile_includes_role_id_used_by_mobile_navigation(): void
    {
        $member = $this->makeMember();

        $this->actingAs($member, 'sanctum')
            ->getJson('/api/user/profile')
            ->assertOk()
            ->assertJsonPath('data.roles_id', $member->roles->first()->id);
    }

    public function test_member_without_feeds_permission_is_forbidden(): void
    {
        // A user with a role but WITHOUT the view permission.
        $user = $this->makeMember();
        $user->revokePermissionTo(['view-feeds', 'view-forum', 'create-feeds']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/feeds')
            ->assertStatus(403);
    }
}
