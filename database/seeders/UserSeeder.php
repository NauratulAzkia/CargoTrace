<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin CargoTrace',
                'email' => 'admin@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::ADMIN,
                'company_name' => 'CargoTrace Global HQ',
                'phone' => '+65-6100-0001',
                'is_active' => true,
            ],
            [
                'name' => 'Nadia Permata (Operator)',
                'email' => 'operator1@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::OPERATOR,
                'company_name' => 'CargoTrace SEA Operations',
                'phone' => '+62-21-555-0101',
                'is_active' => true,
            ],
            [
                'name' => 'Sari Wulandari (Operator)',
                'email' => 'operator2@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::OPERATOR,
                'company_name' => 'CargoTrace Europe Hub',
                'phone' => '+31-10-555-0202',
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'customer1@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::CUSTOMER,
                'company_name' => 'PT Nusantara Electronics',
                'phone' => '+62-21-555-0301',
                'is_active' => true,
            ],
            [
                'name' => 'Dewi Lestari',
                'email' => 'customer2@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::CUSTOMER,
                'company_name' => 'Straits Agri Exports Pte Ltd',
                'phone' => '+65-6555-0302',
                'is_active' => true,
            ],
            [
                'name' => 'Putri Anggraini',
                'email' => 'customer3@cargotrace.test',
                'password' => Hash::make('password123'),
                'role' => UserRole::CUSTOMER,
                'company_name' => 'EuroAsia Apparel GmbH',
                'phone' => '+49-40-555-0303',
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
