<?php

namespace Webkul\Attendance\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\CompanyHoliday;
use Webkul\Attendance\Notifications\AttendanceReminderNotification;
use Webkul\User\Models\User;

class SendAttendanceReminders extends Command
{
    protected $signature = 'attendance:send-reminders';

    protected $description = 'Notifies employees who have not marked attendance for today';

    public function handle(): int
    {
        $today = Carbon::today();

        if (CompanyHoliday::isHoliday($today) || $today->isWeekend()) {
            $this->info('Today is a holiday/weekend — no reminders sent.');

            return self::SUCCESS;
        }

        $markedUserIds = Attendance::whereDate('date', $today)->pluck('user_id');

        $usersToRemind = User::where('status', true)->whereNotIn('id', $markedUserIds)->get();

        foreach ($usersToRemind as $user) {
            $user->notify(new AttendanceReminderNotification);
        }

        $this->info("Reminders sent to {$usersToRemind->count()} employee(s).");

        return self::SUCCESS;
    }
}
