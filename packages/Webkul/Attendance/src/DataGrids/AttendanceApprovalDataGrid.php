<?php

namespace Webkul\Attendance\DataGrids;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class AttendanceApprovalDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('attendances')
            ->leftJoin('users', 'users.id', '=', 'attendances.user_id')
            ->addSelect(
                'attendances.id',
                'users.name as employee_name',
                'attendances.date',
                'attendances.check_in_time',
                'attendances.check_out_time',
                'attendances.status',
                'attendances.is_late',
                'attendances.approval_status'
            )
            ->where('attendances.approval_status', 'pending');

        $this->addFilter('id', 'attendances.id');
        $this->addFilter('employee_name', 'users.name');
        $this->addFilter('date', 'attendances.date');
        $this->addFilter('status', 'attendances.status');

        return $queryBuilder;
    }

    public function prepareColumns(): void
    {
        $this->addColumn([
            'index'      => 'employee_name',
            'label'      => trans('attendance::app.admin.approvals.index.datagrid.employee'),
            'type'       => 'string',
            'searchable' => true,
            'sortable'   => true,
        ]);

        $this->addColumn([
            'index'    => 'date',
            'label'    => trans('attendance::app.admin.approvals.index.datagrid.date'),
            'type'     => 'date',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index'    => 'check_in_time',
            'label'    => trans('attendance::app.admin.approvals.index.datagrid.check-in'),
            'type'     => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index'    => 'check_out_time',
            'label'    => trans('attendance::app.admin.approvals.index.datagrid.check-out'),
            'type'     => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index'      => 'status',
            'label'      => trans('attendance::app.admin.approvals.index.datagrid.status'),
            'type'       => 'string',
            'filterable' => true,
            'sortable'   => true,
        ]);
    }

    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('attendance.approvals.edit')) {
            $this->addAction([
                'index'  => 'approve',
                'icon'   => 'icon-success',
                'title'  => trans('attendance::app.admin.approvals.index.datagrid.approve'),
                'method' => 'POST',
                'url'    => fn ($row) => route('admin.attendance.approvals.approve', $row->id),
            ]);

            // NOTE: Reject needs a mandatory text reason, which a plain
            // DataGrid row action (no input field) can't collect. This is
            // kept as a separate inline form in the Blade view below rather
            // than a DataGrid action, until we confirm Krayin's modal
            // component name to build a proper "reject with reason" dialog.
        }
    }
}
