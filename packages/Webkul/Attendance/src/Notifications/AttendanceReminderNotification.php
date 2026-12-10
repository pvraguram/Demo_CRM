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
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Reminder: Mark Your Attendance Today')
            ->greeting('Hi ' . $notifiable->name . ',')
            ->line('We noticed you have not marked your attendance for today yet.')
            ->line('Please log in to the CRM and check in as soon as possible.')
            ->action('Mark Attendance', url('/attendance'))
            ->line('Thank you!');
    }

    public function toArray($notifiable): array
    {
        return [
            'message' => 'You have not marked your attendance today.',
        ];
    }
}
