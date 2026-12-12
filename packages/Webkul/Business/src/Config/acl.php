<?php

return [
    [
        'key' => 'business_workspace',
        'name' => 'business::app.workspace.title',
        'route' => [
            'admin.business_workspace.index',
            'admin.business_workspace.board',
            'admin.business_workspace.leads.create',
            'admin.business_workspace.leads.store',
            'admin.business_workspace.leads.show',
            'admin.business_workspace.leads.update',
        ],
        'sort' => 2,
    ],
    [
        'key' => 'settings.user.businesses',
        'name' => 'business::app.title',
        'route' => [
            'admin.settings.businesses.index',
            'admin.settings.businesses.store',
            'admin.settings.businesses.edit',
            'admin.settings.businesses.update',
            'admin.settings.businesses.archive',
            'admin.settings.businesses.restore',
        ],
        'sort' => 4,
    ],
];
