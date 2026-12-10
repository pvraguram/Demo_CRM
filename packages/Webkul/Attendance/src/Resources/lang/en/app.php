<?php

return [
    'menu' => [
        'title'       => 'Attendance',
        'title-info'  => 'Track employee check-ins and approvals',
        'approvals'   => 'Approvals',
        'holidays'    => 'Holidays',
        'reports'     => 'Reports',
        'settings'    => 'Settings',
    ],

    'acl' => [
        'title'            => 'Attendance',
        'approvals'        => 'Approvals',
        'approvals-edit'   => 'Approve / Reject',
        'holidays'         => 'Holidays',
        'holidays-create'  => 'Create',
        'holidays-edit'    => 'Edit',
        'holidays-delete'  => 'Delete',
        'settings'         => 'Settings',
        'reports'          => 'Reports',
    ],

    'admin' => [
        'approvals' => [
            'index' => [
                'title'               => 'Attendance Approvals',
                'reject-title'        => 'Reject Attendance',
                'reject-reason-label' => 'Reason for rejection',
                'approve-success'     => 'Attendance approved successfully.',
                'reject-success'      => 'Attendance rejected successfully.',
                'override-success'    => 'Attendance record updated successfully.',
                'datagrid'            => [
                    'employee'  => 'Employee',
                    'date'      => 'Date',
                    'check-in'  => 'Check-In',
                    'check-out' => 'Check-Out',
                    'status'    => 'Status',
                    'approve'   => 'Approve',
                    'reject'    => 'Reject',
                ],
            ],
        ],

        'holidays' => [
            'index' => [
                'title'          => 'Company Holidays',
                'create-btn'     => 'Add Holiday',
                'create-title'   => 'Add a Holiday',
                'edit-title'     => 'Edit Holiday',
                'create-success' => 'Holiday added successfully.',
                'update-success' => 'Holiday updated successfully.',
                'delete-success' => 'Holiday removed successfully.',
                'yes'            => 'Yes',
                'no'             => 'No',
                'create'         => [
                    'date'      => 'Date',
                    'title'     => 'Holiday Name',
                    'recurring' => 'Repeats every year',
                    'save-btn'  => 'Save',
                ],
                'datagrid' => [
                    'date'      => 'Date',
                    'title'     => 'Title',
                    'recurring' => 'Recurring',
                    'edit'      => 'Edit',
                    'delete'    => 'Delete',
                ],
            ],
        ],

        'settings' => [
            'title'          => 'Attendance Settings',
            'late-cutoff'    => 'Late Cutoff Time',
            'reminder-time'  => 'Daily Reminder Time',
            'save-btn'       => 'Save Settings',
        ],

        'reports' => [
            'index' => [
                'title'       => 'Attendance Report',
                'export-btn'  => 'Export to Excel',
                'filter-btn'  => 'Filter',
                'employee'    => 'Employee',
                'present'     => 'Present',
                'absent'      => 'Absent',
                'half-day'    => 'Half Day',
                'late'        => 'Late',
                'empty'       => 'No records for this month.',
            ],
        ],
    ],

    'employee' => [
        'index' => [
            'title'            => 'My Attendance',
            'holiday-message'  => 'Today is a holiday / weekend. Attendance marking is not required.',
            'check-in-btn'     => 'Check In',
            'checked-in-at'    => 'Checked in at :time',
            'late-badge'       => 'Late',
            'check-out-btn'    => 'Check Out',
            'status-label'     => 'Status',
            'this-month'       => 'This Month',
            'date'             => 'Date',
            'check-in'         => 'Check-In',
            'check-out'        => 'Check-Out',
            'status'           => 'Status',
            'approval'         => 'Approval',
            'empty'            => 'No records yet this month.',
        ],
    ],
];
