<?php

return [
    [
        'key' => 'settings.automation.meta_ads',
        'name' => 'meta_ads::app.acl.title',
        'route' => [
            'admin.settings.meta_ads.index',
            'admin.settings.meta_ads.accounts.store',
            'admin.settings.meta_ads.accounts.test',
            'admin.settings.meta_ads.accounts.subscribe',
            'admin.settings.meta_ads.accounts.sync_forms',
            'admin.settings.meta_ads.accounts.destroy',
            'admin.settings.meta_ads.forms.edit',
            'admin.settings.meta_ads.forms.update',
            'admin.settings.meta_ads.forms.sync_leads',
            'admin.settings.meta_ads.leads.assign_queued',
            'admin.settings.meta_ads.leads.retry',
        ],
        'sort' => 5,
    ],
];
