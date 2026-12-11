<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Attendance\Models\Attendance;
use Webkul\Email\Models\Email;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

it('renders CRM branding instead of Krayin on authentication pages', function () {
    foreach ([
        route('admin.session.create'),
        route('admin.forgot_password.create'),
        route('admin.reset_password.create', ['token' => 'demo-token']),
    ] as $url) {
        test()->get($url)
            ->assertOk()
            ->assertSee('CRM', false)
            ->assertDontSee('krayin', false)
            ->assertDontSee('webkul', false);
    }
});

it('renders hover flyouts, icons, badges, and direct links for Mail and Attendance in the desktop sidebar', function () {
    $admin = getDefaultAdmin();

    $unreadBefore = Email::query()
        ->where('folders', 'like', '%"inbox"%')
        ->whereNull('parent_id')
        ->where('is_read', 0)
        ->count();

    Email::create([
        'subject' => 'Unread Demo Sidebar Check',
        'source' => 'web',
        'name' => 'Demo Sender',
        'user_type' => 'person',
        'is_read' => 0,
        'folders' => ['inbox'],
        'from' => 'sender@demo.invalid',
        'sender' => ['email' => 'sender@demo.invalid', 'name' => 'Demo Sender'],
        'reply_to' => [],
        'cc' => [],
        'bcc' => [],
        'unique_id' => uniqid('sidebar-', true).'@crm.local',
        'message_id' => uniqid('msg-', true).'@crm.local',
        'reference_ids' => [],
        'reply' => 'Checking sidebar badge count.',
    ]);

    $pendingBefore = Attendance::pending()->count();

    $employee = User::create([
        'name' => 'Sidebar Attendance Employee',
        'email' => 'sidebar-attendance-'.uniqid().'@demo.invalid',
        'password' => bcrypt('password'),
        'status' => 1,
        'role_id' => $admin->role_id,
        'view_permission' => 'global',
    ]);

    Attendance::create([
        'user_id' => $employee->id,
        'date' => now()->toDateString(),
        'check_in_time' => now(),
        'status' => 'present',
        'is_late' => false,
        'approval_status' => 'pending',
    ]);

    $response = test()->actingAs($admin, 'user')
        ->get(route('admin.dashboard.index'))
        ->assertOk();

    $response
        ->assertSee('data-flyout-key="mail"', false)
        ->assertSee('data-flyout-key="attendance"', false)
        ->assertSee('openSidebarMenu(\'mail\', $event)', false)
        ->assertSee('openSidebarMenu(\'attendance\', $event)', false)
        ->assertSee(route('attendance.index'), false)
        ->assertSee(route('admin.attendance.approvals.index'), false)
        ->assertSee('My Attendance', false)
        ->assertSee((string) ($unreadBefore + 1), false)
        ->assertSee((string) ($pendingBefore + 1), false)
        ->assertDontSee('krayincrm.com', false)
        ->assertDontSee('bagisto.png', false);
});
