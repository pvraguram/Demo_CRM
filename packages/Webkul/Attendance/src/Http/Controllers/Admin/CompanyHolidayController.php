<?php

namespace Webkul\Attendance\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Attendance\DataGrids\CompanyHolidayDataGrid;
use Webkul\Attendance\Models\CompanyHoliday;

class CompanyHolidayController extends Controller
{
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(CompanyHolidayDataGrid::class)->process();
        }

        return view('attendance::admin.holidays.index');
    }

    /**
     * Returns one holiday's data as JSON for the edit modal's
     * `editModal(url)` fetch — mirrors SourceController's edit().
     */
    public function edit(int $id): JsonResponse
    {
        $holiday = CompanyHoliday::findOrFail($id);

        return new JsonResponse([
            'data' => [
                'id'                  => $holiday->id,
                'date'                => $holiday->date->format('Y-m-d'),
                'title'               => $holiday->title,
                'is_recurring_yearly' => $holiday->is_recurring_yearly,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'date'                => 'required|date',
            'title'               => 'required|string|max:255',
            'is_recurring_yearly' => 'boolean',
        ]);

        CompanyHoliday::create([
            'date'                => $request->input('date'),
            'title'               => $request->input('title'),
            'is_recurring_yearly' => $request->boolean('is_recurring_yearly'),
        ]);

        return new JsonResponse([
            'message' => trans('attendance::app.admin.holidays.index.create-success'),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'date'                => 'required|date',
            'title'               => 'required|string|max:255',
            'is_recurring_yearly' => 'boolean',
        ]);

        $holiday = CompanyHoliday::findOrFail($id);

        $holiday->update([
            'date'                => $request->input('date'),
            'title'               => $request->input('title'),
            'is_recurring_yearly' => $request->boolean('is_recurring_yearly'),
        ]);

        return new JsonResponse([
            'message' => trans('attendance::app.admin.holidays.index.update-success'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        CompanyHoliday::findOrFail($id)->delete();

        return new JsonResponse([
            'message' => trans('attendance::app.admin.holidays.index.delete-success'),
        ]);
    }
}
