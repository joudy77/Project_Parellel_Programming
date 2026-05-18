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

    /**
     * Create a new job instance.
     */
    protected $item;
    public function __construct()
    {
        
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
       //$admin = User::where('role', 'admin')->first();

        //$locale = $admin->preferred_language ?? 'ar';
        $name = $this->item->trade_name ?? $this->item->name;
/*
        $messages = [
            'ar' => [
                'title' => '🔴 انخفاض المخزون!',
                'body' => "الكمية المتبقية من $name هي {$this->item->quantity}.",
            ],
            'en' => [
                'title' => '🔴 Low Stock Alert!',
                'body' => "Only {$this->item->quantity} left of $name.",
            ],
        ];

        $msg = $messages[$locale];

        // أرسل الإشعار عبر Firebase
       // $messaging = app('firebase.messaging');
       // $message = CloudMessage::withTarget('token', $admin->fcm_token)
                    //->withNotification(Notification::create($msg['title'], $msg['body']));
        //$messaging->send($message);*/
        $notification=ModelsNotification::create([
            'user_id'=>1,
            'title'=>'Low Stock Alert!',
            'content'=>"Only {$this->item->quantity} left of $name."
        ]);
    }
        //
    }

