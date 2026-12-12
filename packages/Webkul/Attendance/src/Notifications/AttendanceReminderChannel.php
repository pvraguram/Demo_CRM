<?php

namespace Webkul\Attendance\Notifications;

use Webkul\Admin\Repositories\NotificationRepository;
use Webkul\User\Models\User;

class AttendanceReminderChannel
{
    public function __construct(protected NotificationRepository $notifications) {}

    public function send(User $user, AttendanceReminderNotification $notification): void
    {
        $this->notifications->create([
            'entity_type' => 'attendance',
            'action' => 'reminder',
            'user_id' => $user->id,
            'title' => trans('attendance::app.reminder.title'),
            'description' => trans('attendance::app.reminder.description'),
            'route' => route('attendance.index'),
        ]);
    }
}
