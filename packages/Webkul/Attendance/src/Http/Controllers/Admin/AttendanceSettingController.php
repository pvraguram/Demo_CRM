<?php

namespace Webkul\Attendance\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Attendance\Models\AttendanceSetting;

class AttendanceSettingController extends Controller
{
    public function edit()
    {
        $cutoff       = AttendanceSetting::get('late_cutoff_time', '09:30:00');
        $reminderTime = AttendanceSetting::get('reminder_notification_time', '11:00:00');

        return view('attendance::admin.settings.edit', compact('cutoff', 'reminderTime'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'late_cutoff_time'           => 'required|date_format:H:i',
            'reminder_notification_time' => 'required|date_format:H:i',
        ]);

        AttendanceSetting::set('late_cutoff_time', $request->input('late_cutoff_time') . ':00');
        AttendanceSetting::set('reminder_notification_time', $request->input('reminder_notification_time') . ':00');

        return back()->with('success', 'Attendance settings updated.');
    }
}
