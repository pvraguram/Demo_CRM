<?php

return [
    [
        'key' => 'attendance',
        'name' => 'attendance::app.menu.title',
        'info' => 'attendance::app.menu.title-info',
        'route' => 'attendance.index',
        'sort' => 8,
        'icon-class' => 'icon-calendar',
    ],
    [
        'key' => 'attendance.my',
        'name' => 'attendance::app.menu.my-attendance',
        'route' => 'attendance.index',
        'sort' => 0,
        'icon-class' => 'icon-user',
    ],
    [
        'key' => 'attendance.approvals',
        'name' => 'attendance::app.menu.approvals',
        'route' => 'admin.attendance.approvals.index',
        'sort' => 1,
        'icon-class' => 'icon-tick',
    ],
    [
        'key' => 'attendance.holidays',
        'name' => 'attendance::app.menu.holidays',
        'route' => 'admin.attendance.holidays.index',
        'sort' => 2,
        'icon-class' => 'icon-calendar',
    ],
    [
        'key' => 'attendance.reports',
        'name' => 'attendance::app.menu.reports',
        'route' => 'admin.attendance.reports.index',
        'sort' => 3,
        'icon-class' => 'icon-stats-up',
    ],
    [
        'key' => 'attendance.settings',
        'name' => 'attendance::app.menu.settings',
        'route' => 'admin.attendance.settings.edit',
        'sort' => 4,
        'icon-class' => 'icon-setting',
    ],
];
