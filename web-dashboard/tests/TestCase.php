<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeds the Spatie role/permission setup the app expects.
 *
 * Mirrors database/seeders/RoleSeeder.php without touching the real seeder
 * (keeps the test run hermetic and fast).
 */
trait SeedsRoles
{
    /**
     * Create the roles + permissions used by the API middleware.
     */
    protected function seedRoles(): void
    {
        // Reset Spatie's permission cache (stale cache breaks role checks).
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::create(['name' => 'Admin']);
        Role::create(['name' => 'Mahasiswa']);
        Role::create(['name' => 'User']);

        $admin->givePermissionTo(Permission::create(['name' => 'view-feeds']));
        $admin->givePermissionTo(Permission::create(['name' => 'create-feeds']));
        $admin->givePermissionTo(Permission::create(['name' => 'edit-feeds']));
        $admin->givePermissionTo(Permission::create(['name' => 'delete-feeds']));
        $admin->givePermissionTo(Permission::create(['name' => 'view-forum']));
        $admin->givePermissionTo(Permission::create(['name' => 'create-forum']));
        $admin->givePermissionTo(Permission::create(['name' => 'edit-forum']));
        $admin->givePermissionTo(Permission::create(['name' => 'delete-forum']));
    }

    /**
     * A regular user that can view feeds/forum (mirrors role "Mahasiswa").
     */
    protected function makeMember(array $attributes = [])
    {
        $user = $this->makeUser($attributes);

        $user->assignRole('Mahasiswa');
        $user->givePermissionTo(['view-feeds', 'view-forum', 'create-feeds']);

        return $user;
    }

    /**
     * An admin user (role "Admin" - capital, as in RoleSeeder).
     */
    protected function makeAdmin(array $attributes = [])
    {
        $user = $this->makeUser($attributes);

        $user->assignRole('Admin');

        return $user;
    }

    /**
     * A user + the users_profile row the resources expect to exist.
     */
    private function makeUser(array $attributes = [])
    {
        $user = \App\Models\User::create(array_merge([
            'username' => 'user_' . uniqid(),
            'name'     => 'Test User',
            'email'    => 'user_' . uniqid() . '@test.local',
            'password' => bcrypt('password'),
            'status'   => 'offline',
        ], $attributes));

        \App\Models\UserProfile::create([
            'user_id' => $user->id,
            'bio'     => null,
            'major'   => null,
        ]);

        return $user;
    }

    /**
     * A content row (feeds or forum) with the minimum required columns.
     */
    protected function makeContent(\App\Models\User $author, array $attributes = [])
    {
        return \App\Models\Content::create(array_merge([
            'user_id'       => $author->id,
            'categories_id' => 1,
            'title'         => 'Test content',
            'media'         => null,
            'content'       => 'Isi konten uji coba',
            'content_type'  => 'feeds',
            'folder_id'     => 1,
            'sentiment'     => 'neutral',
        ], $attributes));
    }
}

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, SeedsRoles;
}
