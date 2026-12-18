<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Rslanzi\SaasSupportSdk\Livewire\Widget;

final class SupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/support.php', 'support');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'support');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'support');
        $this->publishes([__DIR__.'/../resources/lang' => $this->app->langPath('vendor/support')], 'support-lang');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        Livewire::component('support.widget', Widget::class);

        $this->publishes([__DIR__.'/../config/support.php' => config_path('support.php')], 'support-config');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/support')], 'support-views');
    }
}
