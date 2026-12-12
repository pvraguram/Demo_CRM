<?php

return [
    [
        'key' => 'attendance',
        'name' => 'attendance::app.acl.title',
        'route' => 'attendance.index',
        'sort' => 1,
    ], [
        'key' => 'attendance.my',
        'name' => 'attendance::app.acl.my-attendance',
        'route' => ['attendance.index', 'attendance.check-in', 'attendance.check-out'],
        'sort' => 0,
    ], [
        'key' => 'attendance.approvals',
        'name' => 'attendance::app.acl.approvals',
        'route' => 'admin.attendance.approvals.index',
        'sort' => 1,
    ], [
        'key' => 'attendance.approvals.edit',
        'name' => 'attendance::app.acl.approvals-edit',
        'route' => ['admin.attendance.approvals.approve', 'admin.attendance.approvals.reject', 'admin.attendance.approvals.override'],
        'sort' => 1,
    ], [
        'key' => 'attendance.holidays',
        'name' => 'attendance::app.acl.holidays',
        'route' => 'admin.attendance.holidays.index',
        'sort' => 2,
    ], [
        'key' => 'attendance.holidays.create',
        'name' => 'attendance::app.acl.holidays-create',
        'route' => ['admin.attendance.holidays.store'],
        'sort' => 1,
    ], [
        'key' => 'attendance.holidays.edit',
        'name' => 'attendance::app.acl.holidays-edit',
        'route' => ['admin.attendance.holidays.edit', 'admin.attendance.holidays.update'],
        'sort' => 2,
    ], [
        'key' => 'attendance.holidays.delete',
        'name' => 'attendance::app.acl.holidays-delete',
        'route' => 'admin.attendance.holidays.destroy',
        'sort' => 3,
    ], [
        'key' => 'attendance.reports',
        'name' => 'attendance::app.acl.reports',
        'route' => ['admin.attendance.reports.index', 'admin.attendance.reports.export'],
        'sort' => 3,
    ], [
        'key' => 'attendance.settings',
        'name' => 'attendance::app.acl.settings',
        'route' => ['admin.attendance.settings.edit', 'admin.attendance.settings.update'],
        'sort' => 4,
    ],
];
