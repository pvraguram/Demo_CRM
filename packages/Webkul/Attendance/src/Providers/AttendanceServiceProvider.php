<?php

namespace Webkul\Attendance\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Webkul\Attendance\Console\Commands\SendAttendanceReminders;
use Webkul\Attendance\Models\AttendanceSetting;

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
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadRoutesFrom(__DIR__.'/../Routes/employee-routes.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin-routes.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'attendance');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'attendance');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendAttendanceReminders::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                $schedule->command('attendance:send-reminders')
                    ->everyMinute()
                    ->when(fn () => Schema::hasTable('attendance_settings')
                        && now()->format('H:i') === substr(AttendanceSetting::get('reminder_notification_time', '11:00:00'), 0, 5));
            });
        }
    }

    /**
     * Register package config — confirmed keys, matching WebFormServiceProvider exactly.
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/menu.php', 'menu.admin');

        $this->mergeConfigFrom(dirname(__DIR__).'/Config/acl.php', 'acl');
    }
}
