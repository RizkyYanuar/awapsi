<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Ketua
        User::updateOrCreate(
            ['email' => 'ketua@awapsi.test'],
            [
                'name' => 'Ketua AWAPSI',
                'password' => 'password',
                'role' => 'ketua',
                'status_akun' => 'aktif',
            ]
        );

        // Akun Manager
        User::updateOrCreate(
            ['email' => 'manager@awapsi.test'],
            [
                'name' => 'Manager AWAPSI',
                'password' => 'password',
                'role' => 'manager',
                'status_akun' => 'aktif',
            ]
        );

        // Akun Wasit
        for ($i = 1; $i <= 10; $i++) {
            User::updateOrCreate(
                ['email' => "wasit{$i}@awapsi.test"],
                [
                    'name' => "Wasit {$i}",
                    'password' => 'password',
                    'role' => 'wasit',
                    'status_akun' => 'aktif',
                ]
            );
        }

        $this->call(SuratTugasSeeder::class);
    }
}
