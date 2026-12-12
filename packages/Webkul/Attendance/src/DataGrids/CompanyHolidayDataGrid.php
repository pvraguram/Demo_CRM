<?php

namespace Webkul\Attendance\DataGrids;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class CompanyHolidayDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('company_holidays')
            ->addSelect(
                'company_holidays.id',
                'company_holidays.date',
                'company_holidays.title',
                'company_holidays.is_recurring_yearly'
            );

        $this->addFilter('id', 'company_holidays.id');

        return $queryBuilder;
    }

    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'date',
            'label' => trans('attendance::app.admin.holidays.index.datagrid.date'),
            'type' => 'date',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'title',
            'label' => trans('attendance::app.admin.holidays.index.datagrid.title'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'is_recurring_yearly',
            'label' => trans('attendance::app.admin.holidays.index.datagrid.recurring'),
            'type' => 'boolean',
            'sortable' => true,
            'closure' => fn ($row) => trans('attendance::app.admin.holidays.index.'.($row->is_recurring_yearly ? 'yes' : 'no')),
        ]);
    }

    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('attendance.holidays.edit')) {
            $this->addAction([
                'index' => 'edit',
                'icon' => 'icon-edit',
                'title' => trans('attendance::app.admin.holidays.index.datagrid.edit'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.attendance.holidays.edit', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('attendance.holidays.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('attendance::app.admin.holidays.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => fn ($row) => route('admin.attendance.holidays.destroy', $row->id),
            ]);
        }
    }
}
