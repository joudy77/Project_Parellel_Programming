<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class ProcessDailySalesNoBatch extends Command
{
    protected $signature = 'sales:process-daily-no-batch {count? : عدد الطلبات للاختبار}';
    protected $description = 'معالجة بدون دفعات — للاختبار والمقارنة';

    public function handle(): int
    {
        $count = $this->argument('count') ?? Order::whereDate('created_at', now()->toDateString())->where('status', 'completed')->count();
        
        $this->info("Processing {$count} orders...");
        $this->warn("⚠️  loading all data into memory at once!");

        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        // ❌ تحميل كل شيء + علاقات ثقيلة
        $orders = Order::with(['items.product', 'user'])
            ->where('status', 'completed')
            ->whereDate('created_at', now()->toDateString())
            ->limit($count)
            ->get();

        $afterLoadMemory = memory_get_peak_usage(true);
        $this->info("Memory after loading: " . $this->formatBytes($afterLoadMemory));

        $summary = [];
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
        }

        $peakMemory = memory_get_peak_usage(true);
        $duration = microtime(true) - $startTime;

        $this->info("اكتمل!");
        $this->table(
            ['norm ', ' value'],
            [
                ['Number of Orders', $count],
                ['Processing Time', round($duration, 2) . ' second'],
                ['Memory after Loading', $this->formatBytes($afterLoadMemory)],
                ['Memory Peak', $this->formatBytes($peakMemory)],
                ['Product Count', count($summary)],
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