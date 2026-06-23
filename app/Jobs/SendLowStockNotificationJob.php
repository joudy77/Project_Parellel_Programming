<?php

namespace App\Jobs;

use App\Models\Notification as ModelsNotification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendLowStockNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $item;
    public function __construct()
    {
        
        
    }

    public function handle(): void
    {

        $name = $this->item->trade_name ?? $this->item->name;

        $notification=ModelsNotification::create([
            'user_id'=>1,
            'title'=>'Low Stock Alert!',
            'content'=>"Only {$this->item->quantity} left of $name."
        ]);
    }
        
    }

