<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [10, 30, 60];
    public $timeout = 60;
    public $memory = 128; // MB

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (!$order) {
            Log::error("Order not found: {$this->orderId}");
            return;
        }

        // محاكاة معالجة (1-2 ثانية)
        sleep(rand(1, 2));
        
        $order->update(['status' => 'processing']);
        Log::info("Order processed: {$this->orderId}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Failed to process order {$this->orderId}: " . $exception->getMessage());
    }
}