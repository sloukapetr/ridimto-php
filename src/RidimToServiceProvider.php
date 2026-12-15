<?php

namespace SloukaPetr\RidimTo;

use Illuminate\Support\ServiceProvider;

final class RidimToServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RidimTo::class);
    }
}
