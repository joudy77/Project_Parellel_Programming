<?php

namespace App\Listeners;

use App\Events\StockUpdated;
use App\Jobs\SendLowStockNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class CheckLowStock
{
   
    public function __construct()
    {
        //
    }

    
    
    public function handle(StockUpdated $event)
    {
        $item = $event->item;

        if ($item->quantity <=15) {
            dispatch(new SendLowStockNotificationJob($item));
        }
    }
}
