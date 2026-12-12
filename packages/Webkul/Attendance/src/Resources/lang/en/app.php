<?php

return [
    'reminder' => [
        'title' => 'Attendance Reminder',
        'description' => 'You have not checked in today.',
    ],
    'request-failed' => 'The request could not be completed. Please try again.',
    'status' => [
        'present' => 'Present',
        'absent' => 'Absent',
        'half_day' => 'Half Day',
        'late' => 'Late',
    ],
    'approval' => [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'menu' => [
        'title' => 'Attendance',
        'title-info' => 'Track employee check-ins and approvals',
        'my-attendance' => 'My Attendance',
        'approvals' => 'Approvals',
        'holidays' => 'Holidays',
        'reports' => 'Reports',
        'settings' => 'Settings',
    ],

    'acl' => [
        'title' => 'Attendance',
        'my-attendance' => 'My Attendance',
        'approvals' => 'Approvals',
        'approvals-edit' => 'Approve, Reject, or Correct',
        'holidays' => 'Holidays',
        'holidays-create' => 'Create',
        'holidays-edit' => 'Edit',
        'holidays-delete' => 'Delete',
        'settings' => 'Settings',
        'reports' => 'Reports',
    ],

    'admin' => [
        'approvals' => [
            'index' => [
                'title' => 'Attendance Approvals',
                'review-reason-label' => 'Reason',
                'select-status' => 'Select a status',
                'approve-success' => 'Attendance approved successfully.',
                'reject-success' => 'Attendance rejected successfully.',
                'override-success' => 'Attendance record updated successfully.',
                'datagrid' => [
                    'employee' => 'Employee',
                    'date' => 'Date',
                    'check-in' => 'Check-In',
                    'check-out' => 'Check-Out',
                    'status' => 'Status',
                    'approve' => 'Approve',
                    'reject' => 'Reject',
                    'override' => 'Correct Status',
                ],
            ],
        ],

        'holidays' => [
            'index' => [
                'title' => 'Company Holidays',
                'create-btn' => 'Add Holiday',
                'create-title' => 'Add a Holiday',
                'edit-title' => 'Edit Holiday',
                'create-success' => 'Holiday added successfully.',
                'update-success' => 'Holiday updated successfully.',
                'delete-success' => 'Holiday removed successfully.',
                'yes' => 'Yes',
                'no' => 'No',
                'create' => [
                    'date' => 'Date',
                    'title' => 'Holiday Name',
                    'recurring' => 'Repeats every year',
                    'save-btn' => 'Save',
                ],
                'datagrid' => [
                    'date' => 'Date',
                    'title' => 'Title',
                    'recurring' => 'Recurring',
                    'edit' => 'Edit',
                    'delete' => 'Delete',
                ],
            ],
        ],

        'settings' => [
            'title' => 'Attendance Settings',
            'late-cutoff' => 'Late Cutoff Time',
            'reminder-time' => 'Daily Reminder Time',
            'save-btn' => 'Save Settings',
            'timezone' => 'Times use the :timezone time zone.',
            'saved' => 'Attendance settings updated.',
        ],

        'reports' => [
            'index' => [
                'title' => 'Attendance Report',
                'export-btn' => 'Export to Excel',
                'filter-btn' => 'Apply Filters',
                'month' => 'Month',
                'year' => 'Year',
                'unknown-employee' => 'Unknown employee',
                'employee' => 'Employee',
                'present' => 'Present',
                'absent' => 'Absent',
                'half-day' => 'Half Day',
                'late' => 'Late',
                'empty' => 'No records for this month.',
            ],
        ],
    ],

    'employee' => [
        'index' => [
            'title' => 'My Attendance',
            'today' => 'Today',
            'holiday-message' => 'Today is a holiday or weekend.',
            'review-note' => 'Reviewer note',
            'already-recorded' => 'Attendance has already been recorded for today.',
            'no-check-in' => 'You have not checked in today.',
            'already-checked-out' => 'You have already checked out today.',
            'checked-out-at' => 'Checked out at :time',
            'check-in-btn' => 'Check In',
            'checked-in-at' => 'Checked in at :time',
            'check-out-btn' => 'Check Out',
            'this-month' => 'This Month’s Attendance',
            'date' => 'Date',
            'check-in' => 'Check-In',
            'check-out' => 'Check-Out',
            'status' => 'Status',
            'approval' => 'Approval',
            'empty' => 'No records yet this month.',
        ],
    ],
];
