<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Folder;
use Illuminate\Support\Facades\Hash;

class DefaultUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Creating Dosen User
        $superAdmin = User::create([
            'username' => '01020304',
            'name' => 'Super Admin', 
            'email' => 'superadmin@widit.com',
            'password' => Hash::make('sadmin123'),
            'status' => 'offline'
        ]);
        $superAdmin->assignRole('Dosen');
        // Creating path folder Admin User
        Folder::create([
            'user_id' => $superAdmin->id,
            'dir' => '_01020304/',
            'status' => 'Dosen'
        ]);

        // Creating Admin User
        $admin = User::create([
            'username' => '01020305',
            'name' => 'Admin', 
            'email' => 'admin@widit.com',
            'password' => Hash::make('admin123'),
            'status' => 'offline'
        ]);
        $admin->assignRole('Admin');

        // Creating path folder Admin
        Folder::create([
            'user_id' => $admin->id,
            'dir' => '_01020305/',
            'status' => 'Admin'
        ]);

        // Creating Product Manager User
        $mahasiswa = User::create([
            'username' => '0620101080',
            'name' => 'Ilham HM', 
            'email' => 'ilham@widit.com',
            'password' => Hash::make('user123'),
            'status' => 'offline'
        ]);
        $mahasiswa->assignRole('Mahasiswa');

        // Creating path folder Mahasiswa
        Folder::create([
            'user_id' => $mahasiswa->id,
            'dir' => '_0620101080/',
            'status' => 'Mahasiswa'
        ]);
        
        $user = User::create([
            'username' => '0120304050',
            'name' => 'Jhon Doe', 
            'email' => 'jhon@widit.com',
            'password' => Hash::make('user123'),
            'status' => 'offline'
        ]);
        $user->assignRole('User');

        // Creating path folder User
        Folder::create([
            'user_id' => $user->id,
            'dir' => '_0120304050/',
            'status' => 'User'
        ]);
    }
}
