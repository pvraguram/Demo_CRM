<?php

return [
    'menu' => [
        'title' => 'Meta Ads',
        'title-info' => 'Connect Meta Lead Ads forms, webhooks, and round-robin routing',
    ],

    'acl' => [
        'title' => 'Meta Ads',
    ],

    'admin' => [
        'index' => [
            'title' => 'Meta Ads Lead Capture',
            'subtitle' => 'Receive instant leads from Facebook & Instagram Lead Ads and route them via attendance-aware round-robin.',
            'assign-queued-btn' => 'Assign Queued Leads (:count)',
            'webhook-title' => 'Meta Webhook Callback URL',
            'webhook-help' => 'Configure this HTTPS URL in the Meta Developer Portal under Webhooks → Page → leadgen.',
            'stats' => [
                'synced' => 'Synced Leads',
                'queued' => 'Queued (Night / Offline)',
                'failed' => 'Failed Leads',
            ],
        ],

        'accounts' => [
            'add-title' => 'Connect Facebook Page',
            'list-title' => 'Connected Pages',
            'name' => 'Connection Name',
            'page-id' => 'Facebook Page ID',
            'app-id' => 'Meta App ID',
            'app-secret' => 'Meta App Secret',
            'access-token' => 'System User / Page Access Token',
            'verify-token' => 'Webhook Verify Token',
            'actions' => 'Actions',
            'save-btn' => 'Save Connection',
            'test-btn' => 'Test',
            'subscribe-btn' => 'Subscribe',
            'sync-forms-btn' => 'Sync Forms',
            'delete-btn' => 'Delete',
            'empty' => 'No Meta Page connected yet.',
            'create-success' => 'Meta Page connection saved successfully.',
            'verify-success' => 'Verified connection to Meta Page: :page.',
            'subscribe-success' => 'Subscribed Meta Page to leadgen webhook events.',
            'delete-success' => 'Meta Page connection removed.',
        ],

        'forms' => [
            'list-title' => 'Imported Lead Forms',
            'edit-title' => 'Configure Lead Form Routing & Mapping',
            'name' => 'Form Name',
            'pipeline' => 'Pipeline',
            'stage' => 'Stage',
            'lead-type' => 'Lead Type',
            'window' => 'Daytime Window',
            'window-start' => 'Daytime Routing Start',
            'window-end' => 'Daytime Routing End',
            'group' => 'Sales Group',
            'eligible-reps' => 'Eligible Reps Override (optional)',
            'active-label' => 'Enable lead capture & routing for this form',
            'routing-section' => 'Pipeline & Attendance Round-Robin Routing',
            'mapping-section' => 'Meta Question → CRM Field Mapping',
            'actions' => 'Actions',
            'configure-btn' => 'Configure',
            'sync-leads-btn' => 'Sync Leads',
            'save-btn' => 'Save Form Configuration',
            'empty' => 'No Meta Lead Ad forms imported yet.',
            'sync-success' => 'Synced :count Meta Lead Ad form(s).',
            'update-success' => 'Meta form configuration updated.',
        ],

        'leads' => [
            'list-title' => 'Captured Meta Leads & Queue Log',
            'sync-success' => 'Processed :count lead(s) from Meta.',
            'assign-queued-success' => 'Assigned :count queued lead(s) to checked-in sales reps.',
            'retry-success' => 'Meta lead reprocessed successfully.',
            'datagrid' => [
                'leadgen-id' => 'Meta Leadgen ID',
                'form' => 'Form',
                'crm-lead' => 'CRM Lead',
                'assigned-rep' => 'Assigned Rep',
                'status' => 'Sync Status',
                'assignment' => 'Routing Status',
                'retry' => 'Retry',
            ],
        ],
    ],
];
