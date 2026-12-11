<?php

namespace Webkul\MetaAds\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Webkul\Attendance\Models\Attendance;
use Webkul\MetaAds\Console\Commands\AssignQueuedMetaLeads;
use Webkul\MetaAds\Console\Commands\SyncMetaAdLeads;
use Webkul\MetaAds\Services\MetaLeadRouter;

class MetaAdsServiceProvider extends ServiceProvider
{
    /**
     * Register package services and config.
     */
    public function register(): void
    {
        $this->registerConfig();
    }

    /**
     * Bootstrap package services, routes, migrations, views, translations, and listeners.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadRoutesFrom(__DIR__.'/../Routes/admin-routes.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/webhook-routes.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'meta_ads');
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'meta_ads');

        $this->app->register(ModuleServiceProvider::class);

        $this->registerAttendanceListener();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncMetaAdLeads::class,
                AssignQueuedMetaLeads::class,
            ]);

            $this->app->booted(function () {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('meta-ads:assign-queued-leads')->everyFiveMinutes();
                $schedule->command('meta-ads:sync-leads')->everyFifteenMinutes();
            });
        }
    }

    /**
     * Flush queued daytime leads automatically when an employee checks in.
     */
    protected function registerAttendanceListener(): void
    {
        if (! class_exists(Attendance::class)) {
            return;
        }

        $dispatchIfCheckedIn = function (Attendance $attendance): void {
            if (
                $attendance->check_in_time
                && ! $attendance->check_out_time
                && in_array($attendance->status, ['present', 'late', 'half_day'], true)
            ) {
                app(MetaLeadRouter::class)->assignQueuedLeads();
            }
        };

        Attendance::created($dispatchIfCheckedIn);
        Attendance::updated($dispatchIfCheckedIn);
    }

    /**
     * Merge package config into Admin menu, ACL, and meta_ads namespaces.
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/meta_ads.php', 'meta_ads');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/acl.php', 'acl');
    }
}
