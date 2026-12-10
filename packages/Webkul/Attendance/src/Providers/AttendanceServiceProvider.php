<?php

namespace Webkul\Attendance\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Webkul\Attendance\Console\Commands\SendAttendanceReminders;

class AttendanceServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     * Config merging moved here (not boot()), matching WebFormServiceProvider's
     * confirmed real pattern of calling registerConfig() from register().
     */
    public function register(): void
    {
        $this->registerConfig();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->loadRoutesFrom(__DIR__ . '/../Routes/employee-routes.php');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/admin-routes.php');

        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'attendance');

        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'attendance');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendAttendanceReminders::class,
            ]);

            // Schedules the reminder to run daily. Requires your server's
            // cron to call Laravel's scheduler every minute:
            //   * * * * * php /path-to-your-project/artisan schedule:run >> /dev/null 2>&1
            $this->app->booted(function () {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('attendance:send-reminders')->dailyAt('11:00');
            });
        }
    }

    /**
     * Register package config — confirmed keys, matching WebFormServiceProvider exactly.
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__) . '/Config/menu.php', 'menu.admin');

        $this->mergeConfigFrom(dirname(__DIR__) . '/Config/acl.php', 'acl');
    }
}
