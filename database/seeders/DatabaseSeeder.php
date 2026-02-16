<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => 'password',
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User',
                'password' => 'password',
                'role' => 'user',
            ]
        );

        $products = [
            [
                'name' => 'Mechanical Keyboard',
                'description' => 'RGB, hot-swappable, 75%',
                'price' => 500000,
                'status' => 'active',
            ],
            [
                'name' => 'Wireless Mouse',
                'description' => '2.4G + Bluetooth',
                'price' => 150000,
                'status' => 'active',
            ],
            [
                'name' => 'USB-C Hub',
                'description' => 'HDMI + USB 3.0 + PD',
                'price' => 100000,
                'status' => 'active',
            ],
            [
                'name' => 'Old Stock Headset',
                'description' => 'Clearance item',
                'price' => 75000,
                'status' => 'inactive',
            ],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['name' => $p['name']],
                $p
            );
        }
    }
}