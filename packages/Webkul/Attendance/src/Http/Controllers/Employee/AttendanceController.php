<?php

namespace Webkul\Attendance\Http\Controllers\Employee;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\AttendanceSetting;
use Webkul\Attendance\Models\CompanyHoliday;

class AttendanceController extends Controller
{
    /**
     * Shows today's status (or the Check In button) plus this month's history.
     * The Check In button is hidden automatically on holidays/weekends.
     */
    public function index()
    {
        $today = Carbon::today();

        $isHoliday = CompanyHoliday::isHoliday($today);
        $isWeekend = $today->isWeekend();

        $todayAttendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', $today)
            ->first();

        $monthAttendances = Attendance::where('user_id', Auth::id())
            ->forMonth($today->year, $today->month)
            ->orderByDesc('date')
            ->get();

        return view('attendance::employee.index', [
            'isHoliday'        => $isHoliday,
            'isWeekend'        => $isWeekend,
            'todayAttendance'  => $todayAttendance,
            'monthAttendances' => $monthAttendances,
        ]);
    }

    /**
     * Marks check-in for the logged-in employee, once per day.
     * Status is auto-calculated against the configurable late cutoff.
     */
    public function checkIn(Request $request)
    {
        $today = Carbon::today();

        if (CompanyHoliday::isHoliday($today) || $today->isWeekend()) {
            return back()->with('error', 'Attendance cannot be marked on a holiday or weekend.');
        }

        $existing = Attendance::where('user_id', Auth::id())
            ->whereDate('date', $today)
            ->first();

        if ($existing) {
            return back()->with('error', 'You have already checked in today.');
        }

        $now = Carbon::now();

        $cutoff     = AttendanceSetting::get('late_cutoff_time', '09:30:00');
        $cutoffTime = Carbon::createFromTimeString($cutoff);
        $isLate     = $now->format('H:i:s') > $cutoffTime->format('H:i:s');

        // The DB-level unique(user_id, date) constraint is the real safety
        // net here — if two requests race, only one insert will succeed.
        Attendance::create([
            'user_id'         => Auth::id(),
            'date'            => $today,
            'check_in_time'   => $now,
            'status'          => $isLate ? 'late' : 'present',
            'is_late'         => $isLate,
            'approval_status' => 'pending',
        ]);

        return back()->with('success', 'Checked in successfully at ' . $now->format('h:i A') . '.');
    }

    /**
     * Marks check-out for the logged-in employee's existing attendance record.
     * Demotes status to half_day if fewer than 4 hours were worked —
     * adjust the threshold below to whatever your client actually wants.
     */
    public function checkOut(Request $request)
    {
        $today = Carbon::today();

        $attendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', $today)
            ->first();

        if (! $attendance) {
            return back()->with('error', 'You have not checked in today yet.');
        }

        if ($attendance->check_out_time) {
            return back()->with('error', 'You have already checked out today.');
        }

        $attendance->check_out_time = Carbon::now();

        $hoursWorked = $attendance->check_in_time->diffInHours($attendance->check_out_time);

        if ($hoursWorked < 4) {
            $attendance->status = 'half_day';
        }

        $attendance->save();

        return back()->with('success', 'Checked out successfully at ' . $attendance->check_out_time->format('h:i A') . '.');
    }
}
