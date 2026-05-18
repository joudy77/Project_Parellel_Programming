<?php

namespace App\Console\Commands;

use App\Models\DailySalesReport;
use App\Models\Order;
use Illuminate\Console\Command;

class ProcessDailySales extends Command
{
    protected $signature = 'sales:process-daily {--date= : report date (Y-m-d)}';
    protected $description = 'Process daily sales with batching and eager loading for better performance';

    public function handle(): int
    {
        $date = $this->option('date') 
            ? now()->parse($this->option('date')) 
            : now();

        $this->info("Processing sales for: {$date->toDateString()}");

        $ordersCount = Order::whereDate('created_at', $date)
            ->where('status', 'completed')
            ->count();

        if ($ordersCount === 0) {
            $this->warn('No orders found!');
            return self::FAILURE;
        }

        $this->info("Found {$ordersCount} completed orders");

        $summary = [];
        $totalOrders = 0;
        $totalRevenue = 0;

        $startTime = microtime(true);
        $peakMemory = memory_get_usage(true);

        // ✅ مع with() — يحمّل العلاقات مسبقاً
        Order::with(['items.product']) // ← أضفنا eager loading
            ->whereDate('created_at', $date)
            ->where('status', 'completed')
            ->chunk(1000, function ($orders) use (&$summary, &$totalOrders, &$totalRevenue, &$peakMemory) {
                
                foreach ($orders as $order) {
                    foreach ($order->items as $item) {
                        $productId = $item->product_id;

                        if (!isset($summary[$productId])) {
                            $summary[$productId] = [
                                'product_name' => $item->product->name ?? 'Unknown',
                                'quantity' => 0,
                                'revenue' => 0,
                            ];
                        }

                        $summary[$productId]['quantity'] += $item->quantity;
                        $summary[$productId]['revenue'] += $item->quant_price;
                    }

                    $totalOrders++;
                    $totalRevenue += $order->total_price;
                }

                $currentMemory = memory_get_usage(true);
                if ($currentMemory > $peakMemory) {
                    $peakMemory = $currentMemory;
                }
            });

        $duration = round(microtime(true) - $startTime, 2);

        DailySalesReport::updateOrCreate(
            ['report_date' => $date->toDateString()],
            [
                'data' => $summary,
                'total_orders' => $totalOrders,
                'total_revenue' => $totalRevenue,
            ]
        );

        $this->info("✅ Completed!");
        $this->table(
            ['Criterion', 'Value'],
            [
                ['Orders', $totalOrders],
                ['Revenue', number_format($totalRevenue, 2)],
                ['Time', $duration . ' seconds'],
                ['Memory', $this->formatBytes($peakMemory)],
                ['Products', count($summary)],
            ]
        );

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;
        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }
        return round($bytes, 2) . ' ' . $units[$unitIndex];
    }
}