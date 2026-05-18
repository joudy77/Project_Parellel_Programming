<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // إنشاء مستخدم تجريبي
        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'wallet_balance' => 500.00,

        ]);
        Product::create([
            'name' => 'Test Product',
            'description' => 'This is a test product.',
            'price' => 19.99,
            'avail_quantity' => 1,
        ]);
    }
}
