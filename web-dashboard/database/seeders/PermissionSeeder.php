<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $permissions = [
            'create-role',
            'edit-role',
            'delete-role',
            'create-user',
            'edit-user',
            'delete-user',
            'create-feeds',
            'view-feeds',
            'edit-feeds',
            'delete-feeds',
            'create-like-feeds',
            'delete-like-feeds',
            'create-comment-feeds',
            'view-comment-feeds',
            'edit-comment-feeds',
            'delete-comment-feeds',
            'create-forum',
            'view-forum',
            'edit-forum',
            'delete-forum',
            'create-votes-forum',
            'update-votes-forum',
            'delete-votes-forum',
            'create-comment-forum',
            'view-comment-forum',
            'edit-comment-forum',
            'delete-comment-forum',
            'create-profile',
            'view-profile',
            'edit-profile',
            'delete-profile'
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }
    }
}
