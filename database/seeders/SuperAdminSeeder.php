<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@guimeng.local'],
            [
                'name'           => '超级管理员',
                'password'       => Hash::make('admin123456'),
                'station_id'     => 1,
                'balance'        => '0.00',
                'frozen_balance' => '0.00',
                'is_super_admin' => true,
                'is_banned'      => false,
            ]
        );
    }
}
