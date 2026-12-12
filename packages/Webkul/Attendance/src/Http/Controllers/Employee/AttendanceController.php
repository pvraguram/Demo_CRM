<?php

namespace Webkul\Attendance\Http\Controllers\Employee;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\AttendanceSetting;
use Webkul\Attendance\Models\CompanyHoliday;

class AttendanceController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();
        $userId = Auth::guard('user')->id();

        $monthAttendances = Attendance::where('user_id', $userId)
            ->forMonth($today->year, $today->month)
            ->orderByDesc('date')
            ->get();

        return view('attendance::employee.index', [
            'today' => $today,
            'isDayOff' => $today->isWeekend() || CompanyHoliday::isHoliday($today),
            'todayAttendance' => $monthAttendances->first(fn (Attendance $record) => $record->date->isSameDay($today)),
            'monthAttendances' => $monthAttendances,
        ]);
    }

    public function checkIn(): RedirectResponse
    {
        $now = now();
        $date = $now->toDateString();

        if ($now->isWeekend() || CompanyHoliday::isHoliday($now)) {
            return back()->with('error', trans('attendance::app.employee.index.holiday-message'));
        }

        $cutoff = AttendanceSetting::get('late_cutoff_time', '09:30:00');
        $isLate = $now->format('H:i:s') > $cutoff;

        $attendance = Attendance::whereDate('date', $date)->firstOrCreate(
            ['user_id' => Auth::guard('user')->id()],
            [
                'date' => $date,
                'check_in_time' => $now,
                'status' => $isLate ? 'late' : 'present',
                'is_late' => $isLate,
                'approval_status' => 'pending',
            ],
        );

        if (! $attendance->wasRecentlyCreated) {
            return back()->with('error', trans('attendance::app.employee.index.already-recorded'));
        }

        return back()->with('success', trans('attendance::app.employee.index.checked-in-at', ['time' => $now->format('h:i A')]));
    }

    public function checkOut(): RedirectResponse
    {
        $now = now();

        return DB::transaction(function () use ($now) {
            $attendance = Attendance::where('user_id', Auth::guard('user')->id())
                ->whereDate('date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $attendance?->check_in_time) {
                return back()->with('error', trans('attendance::app.employee.index.no-check-in'));
            }

            if ($attendance->check_out_time) {
                return back()->with('error', trans('attendance::app.employee.index.already-checked-out'));
            }

            $attendance->check_out_time = $now;

            if ($attendance->check_in_time->diffInHours($now) < 4) {
                $attendance->status = 'half_day';
            }

            $attendance->save();

            return back()->with('success', trans('attendance::app.employee.index.checked-out-at', ['time' => $now->format('h:i A')]));
        }, 3);
    }
}
