<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;

final class AuditUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/platform-audit-ui.php', 'platform-audit-ui');
    }

    public function boot(): void
    {
        $this->app->make(AuditUiConfiguration::class)->validate();
        $this->app->tag(UserHistoryContribution::class, 'hook.filter:'.UserHistoryContribution::SLOT);
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        if (config('ui-shell.admin.enabled') === true) {
            $this->app->tag(AuditNavigation::class, NavigationContributor::class);
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'platform-audit-ui');
        Blade::componentNamespace('VnrLabs\\Beehive\\PlatformAuditUi\\View', 'platform-audit-ui');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'platform-audit-ui');

        $this->publishes([
            __DIR__.'/../config/platform-audit-ui.php' => config_path('platform-audit-ui.php'),
        ], 'platform-audit-ui-config');
    }
}
