<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer(['layouts.market', 'sell', 'edit'], function ($view) {
            if (!array_key_exists('cities', $view->getData())) {
                $view->with('cities', \App\Models\Annonce::where('status', 'active')
                    ->distinct()->orderBy('location')->pluck('location'));
            }
            if (!array_key_exists('unread', $view->getData())) {
                $view->with('unread', \App\Models\Message::where('receiver_id', auth()->id())
                    ->where('is_read', false)->exists());
            }
        });
    }
}
