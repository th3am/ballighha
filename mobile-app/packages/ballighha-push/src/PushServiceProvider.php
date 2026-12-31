<?php

namespace Ballighha\Push;

use Illuminate\Support\ServiceProvider;

class PushServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) $this->commands([ConfigureAndroid::class]);
    }
}
