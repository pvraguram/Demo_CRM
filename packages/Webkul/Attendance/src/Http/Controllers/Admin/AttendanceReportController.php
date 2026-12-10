<?php

namespace Webkul\Attendance\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Webkul\Attendance\Exports\AttendanceReportExport;
use Webkul\Attendance\Models\Attendance;

class AttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        $year  = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $records = Attendance::with('user')
            ->forMonth($year, $month)
            ->orderBy('date')
            ->get();

        $summary = $records->groupBy('user_id')->map(function ($userRecords) {
            return [
                'user'     => $userRecords->first()->user,
                'present'  => $userRecords->where('status', 'present')->count(),
                'absent'   => $userRecords->where('status', 'absent')->count(),
                'half_day' => $userRecords->where('status', 'half_day')->count(),
                'late'     => $userRecords->where('status', 'late')->count(),
            ];
        });

        return view('attendance::admin.reports.index', compact('records', 'summary', 'year', 'month'));
    }

    public function export(Request $request)
    {
        $year  = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        return Excel::download(
            new AttendanceReportExport($year, $month),
            "attendance-report-{$year}-{$month}.xlsx"
        );
    }
}
