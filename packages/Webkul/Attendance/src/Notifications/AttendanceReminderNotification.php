<?php

namespace Webkul\Attendance\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceReminderNotification extends Notification
{
    use Queueable;

    public function via($notifiable): array
    {
        return [AttendanceReminderChannel::class, 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trans('attendance::app.reminder.title'))
            ->greeting('Hi '.$notifiable->name.',')
            ->line(trans('attendance::app.reminder.description'))
            ->line('Please log in to the CRM and check in as soon as possible.')
            ->action('Mark Attendance', route('attendance.index'))
            ->line('Thank you!');
    }
}
