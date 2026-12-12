<?php

namespace Webkul\Attendance\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Attendance\DataGrids\AttendanceApprovalDataGrid;
use Webkul\Attendance\Models\Attendance;

class AttendanceApprovalController extends Controller
{
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(AttendanceApprovalDataGrid::class)->process();
        }

        return view('attendance::admin.approvals.index');
    }

    public function approve(int $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);

        $attendance->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approval_reason' => null,
        ]);

        return new JsonResponse([
            'message' => trans('attendance::app.admin.approvals.index.approve-success'),
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $attendance = Attendance::findOrFail($id);

        $attendance->update([
            'approval_status' => 'rejected',
            'approved_by' => auth()->id(),
            'approval_reason' => $request->input('reason'),
        ]);

        return new JsonResponse([
            'message' => trans('attendance::app.admin.approvals.index.reject-success'),
        ]);
    }

    /**
     * Lets an admin correct a record (e.g. Present -> Half Day) with a
     * mandatory reason, so there's always an audit trail for overrides.
     */
    public function override(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:present,absent,half_day,late',
            'reason' => 'required|string|max:500',
        ]);

        $attendance = Attendance::findOrFail($id);

        $attendance->update([
            'status' => $request->input('status'),
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approval_reason' => $request->input('reason'),
        ]);

        return new JsonResponse([
            'message' => trans('attendance::app.admin.approvals.index.override-success'),
        ]);
    }
}
