<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class GenerateTestOrders extends Command
{
    protected $signature = 'orders:generate-test {count=10000 : عدد الطلبات}';
    protected $description = 'إنشاء طلبات تجريبية لاختبار Batch Processing (مع إنشاء مستخدمين ومنتجات تلقائياً)';

    public function handle(): int
    {
        $count = (int) $this->argument('count');
        
        // ✅ إنشاء مستخدمين إذا لم يوجدوا
        $users = $this->ensureUsersExist();
        
        // ✅ إنشاء منتجات إذا لم توجدوا
        $products = $this->ensureProductsExist();

        $this->info("إنشاء {$count} طلب تجريبي...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($i = 0; $i < $count; $i++) {
            $product = $products->random();
            $user = $users->random();
            $quantity = rand(1, 3);

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $product->price * $quantity,
                'status' => rand(1, 10) > 2 ? 'completed' : 'pending',
                'created_at' => now()->subDay(),
            ]);

            OrderItem::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $product->price,
                'quant_price' => $product->price * $quantity,
                'status' => 'ordered',
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ تم إنشاء {$count} طلب!");

        return self::SUCCESS;
    }

    /**
     * ✅ إنشاء مستخدمين تلقائياً إذا لم يوجدوا
     */
    private function ensureUsersExist()
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->warn('لا يوجد مستخدمين — جاري الإنشاء...');

            for ($i = 1; $i <= 10; $i++) {
                User::create([
                    'name' => "Test User {$i}",
                    'email' => "test{$i}@example.com",
                    'password' => Hash::make('password123'),
                    'wallet_balance' => rand(10000, 50000),
                    'role' => 'user',
                    'email_verified_at' => now(),
                ]);
            }

            $users = User::all();
            $this->info("✅ تم إنشاء {$users->count()} مستخدمين");
        }

        return $users;
    }

    /**
     * ✅ إنشاء منتجات تلقائياً إذا لم توجدوا
     */
    private function ensureProductsExist()
    {
        $products = Product::all();

        if ($products->isEmpty()) {
            $this->warn('لا يوجد منتجات — جاري الإنشاء...');

            $sampleProducts = [
                ['name' => 'iPhone 15 Pro', 'price' => 4999.99, 'avail_quantity' => 100],
                ['name' => 'Samsung Galaxy S24', 'price' => 3499.99, 'avail_quantity' => 150],
                ['name' => 'Dell XPS 15', 'price' => 8999.99, 'avail_quantity' => 50],
                ['name' => 'iPad Air', 'price' => 2499.99, 'avail_quantity' => 200],
                ['name' => 'AirPods Pro', 'price' => 899.99, 'avail_quantity' => 300],
                ['name' => 'MacBook Air', 'price' => 5499.99, 'avail_quantity' => 80],
                ['name' => 'Sony WH-1000XM5', 'price' => 1299.99, 'avail_quantity' => 120],
                ['name' => 'Nintendo Switch', 'price' => 1799.99, 'avail_quantity' => 90],
            ];

            foreach ($sampleProducts as $product) {
                Product::create([
                    'name' => $product['name'],
                    'description' => "منتج تجريبي - {$product['name']}",
                    'price' => $product['price'],
                    'avail_quantity' => $product['avail_quantity'],
                ]);
            }

            $products = Product::all();
            $this->info("✅ تم إنشاء {$products->count()} منتجات");
        }

        return $products;
    }
}