<?php

namespace Webkul\MetaAds\DataGrids;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class MetaAdLeadDataGrid extends DataGrid
{
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('meta_ad_leads')
            ->leftJoin('meta_ad_forms', 'meta_ad_forms.id', '=', 'meta_ad_leads.meta_ad_form_id')
            ->leftJoin('leads', 'leads.id', '=', 'meta_ad_leads.lead_id')
            ->leftJoin('users', 'users.id', '=', 'meta_ad_leads.assigned_user_id')
            ->addSelect(
                'meta_ad_leads.id',
                'meta_ad_leads.meta_leadgen_id',
                'meta_ad_forms.name as form_name',
                'leads.title as lead_title',
                'users.name as assigned_rep',
                'meta_ad_leads.status',
                'meta_ad_leads.assignment_status',
                'meta_ad_leads.created_at'
            );

        $this->addFilter('id', 'meta_ad_leads.id');
        $this->addFilter('meta_leadgen_id', 'meta_ad_leads.meta_leadgen_id');
        $this->addFilter('form_name', 'meta_ad_forms.name');
        $this->addFilter('lead_title', 'leads.title');
        $this->addFilter('assigned_rep', 'users.name');
        $this->addFilter('status', 'meta_ad_leads.status');
        $this->addFilter('assignment_status', 'meta_ad_leads.assignment_status');

        return $queryBuilder;
    }

    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'meta_leadgen_id',
            'label' => trans('meta_ads::app.admin.leads.datagrid.leadgen-id'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'form_name',
            'label' => trans('meta_ads::app.admin.leads.datagrid.form'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'lead_title',
            'label' => trans('meta_ads::app.admin.leads.datagrid.crm-lead'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'assigned_rep',
            'label' => trans('meta_ads::app.admin.leads.datagrid.assigned-rep'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('meta_ads::app.admin.leads.datagrid.status'),
            'type' => 'string',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'assignment_status',
            'label' => trans('meta_ads::app.admin.leads.datagrid.assignment'),
            'type' => 'string',
            'filterable' => true,
            'sortable' => true,
        ]);
    }

    public function prepareActions(): void
    {
        $this->addAction([
            'index' => 'retry',
            'icon' => 'icon-refresh',
            'title' => trans('meta_ads::app.admin.leads.datagrid.retry'),
            'method' => 'POST',
            'url' => fn ($row) => route('admin.settings.meta_ads.leads.retry', $row->id),
        ]);
    }
}
