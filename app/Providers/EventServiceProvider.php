<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * خريطة الأحداث والمستمعين لها.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        // اكتب الربط بين الأحداث والمستمعين هنا
        \App\Events\StockUpdated::class => [
            \App\Listeners\CheckLowStock::class,
        ],
    ];

    /**
     * أي إعدادات إضافية.
     */
    public function boot(): void
    {
        //
    }
}
