<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Owner
        $this->createUser('Owner', 'owner@resto.com', 'password', 'owner');

        // Chef
        $this->createUser('Chef Juna', 'chef@resto.com', 'password', 'chef');

        // Cashier
        $this->createUser('Kasir 1', 'kasir@resto.com', 'password', 'kasir');

        // Waiter
        $this->createUser('Pelayan 1', 'pelayan@resto.com', 'password', 'pelayan');
    }

    private function createUser($name, $email, $password, $role)
    {
        DB::transaction(function () use ($name, $email, $password, $role) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                ]
            );

            Karyawan::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama' => $name,
                    'jabatan' => $role,
                    'aktif' => true,
                ]
            );
        });
    }
}
