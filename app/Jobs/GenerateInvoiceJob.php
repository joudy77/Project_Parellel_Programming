<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 45;
    public $memory = 256; // MB

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        sleep(rand(2, 4)); // محاكاة إنشاء PDF
        Log::info("Invoice generated for order {$this->orderId}");
    }
}