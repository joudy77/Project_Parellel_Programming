<?php

namespace Database\Seeders;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Nfr9TestSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('بدء إنشاء بيانات اختبار المتطلب 9...');

        $product = Product::create([
            'name' => 'منتج اختبار NFR9',
            'price' => 10.00,
            'description' => 'منتج مخصص لاختبار 100 مستخدم متزامن',
            'avail_quantity' => 100,
            'version' => 1,
        ]);

        $this->command->info("تم إنشاء المنتج #{$product->id} بمخزون 100");

        $tokens = [];

        for ($i = 1; $i <= 100; $i++) {
            $email = "testuser{$i}@nfr9.test";

            $old = User::where('email', $email)->first();
            if ($old) {
                $old->tokens()->delete();
                $old->delete();
            }

            $user = User::create([
                'name' => "Test User {$i}",
                'email' => $email,
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'role' => 'user',
                'wallet_balance' => 1000.00,
            ]);

            $token = $user->createToken('nfr9-test')->plainTextToken;

            OrderItem::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => $product->price,
                'status' => 'in_cart',
            ]);

            $tokens[] = [
                'user_id' => $user->id,
                'email' => $email,
                'token' => $token,
            ];

            if ($i % 10 === 0) {
                $this->command->info("تم إنشاء {$i}/100 مستخدم");
            }
        }

        $outputPath = base_path('tokens.json');
        file_put_contents(
            $outputPath,
            json_encode($tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->command->info('اكتمل! ملف tokens.json جاهز في جذر المشروع');
    }
}