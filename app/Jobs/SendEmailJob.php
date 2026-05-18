<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 30;
    public $memory = 64; // MB

    public function __construct(
        public int $orderId,
        public string $emailType = 'confirmation'
    ) {}

    public function handle(): void
    {
        sleep(rand(1, 3)); // محاكاة إرسال بريد
        Log::info("Email sent for order {$this->orderId}");
    }
}