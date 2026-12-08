<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $admin = Role::create(['name' => 'Admin']);
        $mahasiswa = Role::create(['name' => 'Mahasiswa']);
        $dosen = Role::create(['name' => 'Dosen']);
        $user = Role::create(['name' => 'User']);

        $admin->givePermissionTo([
            'create-user',
            'edit-user',
            'delete-user',
            'create-feeds',
            'view-feeds',
            'edit-feeds',
            'delete-feeds',
            'create-forum',
            'view-forum',
            'edit-forum',
            'delete-forum',
            'create-comment-feeds',
            'view-comment-feeds',
            'edit-comment-feeds',
            'delete-comment-feeds',
            'create-comment-forum',
            'view-comment-forum',
            'edit-comment-forum',
            'delete-comment-forum',
            'create-profile',
            'view-profile',
            'edit-profile',
            'delete-profile'
        ]);

        $mahasiswa->givePermissionTo([
            'create-feeds',
            'view-feeds',
            'edit-feeds',
            'delete-feeds',
            'create-forum',
            'view-forum',
            'edit-forum',
            'delete-forum',
            'create-comment-feeds',
            'view-comment-feeds',
            'edit-comment-feeds',
            'delete-comment-feeds',
            'create-comment-forum',
            'view-comment-forum',
            'edit-comment-forum',
            'delete-comment-forum',
            'create-profile',
            'view-profile',
            'edit-profile',
            'delete-profile'
        ]);

        $dosen->givePermissionTo([
            'create-feeds',
            'view-feeds',
            'edit-feeds',
            'delete-feeds',
            'view-forum',
            'create-comment-feeds',
            'view-comment-feeds',
            'edit-comment-feeds',
            'delete-comment-feeds',
            'create-comment-forum',
            'view-comment-forum',
            'edit-comment-forum',
            'delete-comment-forum',
            'create-profile',
            'view-profile',
            'edit-profile',
            'delete-profile'
        ]);
        
        $user->givePermissionTo([
            'create-feeds',
            'view-feeds',
            'edit-feeds',
            'delete-feeds',
            'create-comment-feeds',
            'view-comment-feeds',
            'edit-comment-feeds',
            'delete-comment-feeds',
            'create-profile',
            'view-profile',
            'edit-profile',
            'delete-profile'
        ]);
    }
}
