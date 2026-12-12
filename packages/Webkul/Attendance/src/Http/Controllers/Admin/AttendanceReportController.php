<?php

namespace Webkul\Attendance\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Webkul\Attendance\Exports\AttendanceReportExport;
use Webkul\Attendance\Models\Attendance;

class AttendanceReportController extends Controller
{
    public function index(Request $request): View
    {
        [$year, $month] = $this->period($request);

        $records = Attendance::with('user')
            ->forMonth($year, $month)
            ->orderBy('date')
            ->get();

        $summary = $records->groupBy('user_id')->map(function ($userRecords) {
            return [
                'user' => $userRecords->first()->user,
                'present' => $userRecords->where('status', 'present')->count(),
                'absent' => $userRecords->where('status', 'absent')->count(),
                'half_day' => $userRecords->where('status', 'half_day')->count(),
                'late' => $userRecords->where('status', 'late')->count(),
            ];
        });

        return view('attendance::admin.reports.index', compact('summary', 'year', 'month'));
    }

    public function export(Request $request)
    {
        [$year, $month] = $this->period($request);

        return Excel::download(
            new AttendanceReportExport($year, $month),
            "attendance-report-{$year}-{$month}.xlsx"
        );
    }

    private function period(Request $request): array
    {
        $data = $request->validate([
            'year' => 'sometimes|required|integer|min:1000|max:9999',
            'month' => 'sometimes|required|integer|min:1|max:12',
        ]);

        return [(int) ($data['year'] ?? now()->year), (int) ($data['month'] ?? now()->month)];
    }
}
