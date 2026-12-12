<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\AttendanceSetting;
use Webkul\Attendance\Models\CompanyHoliday;
use Webkul\Installer\Http\Middleware\CanInstall;
use Webkul\MetaAds\Services\MetaLeadRouter;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

beforeEach(function () {
    config([
        'database.default' => 'attendance_test',
        'database.connections.attendance_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'foreign_key_constraints' => true,
        ],
    ]);

    $this->artisan('migrate', [
        '--path' => [
            'packages/Webkul/User/src/Database/Migrations',
            'packages/Webkul/Attribute/src/Database/Migrations',
            'packages/Webkul/Core/src/Database/Migrations',
            'packages/Webkul/Admin/src/Database/Migrations/2021_06_07_162808_add_lead_view_permission_column_in_users_table.php',
            'packages/Webkul/Attendance/src/Database/Migrations',
            'packages/Webkul/Admin/src/Database/Migrations/2026_10_14_120000_create_notifications_table.php',
        ],
    ])->assertSuccessful();

    $this->withoutMiddleware(CanInstall::class);
    $this->travelTo(now()->setDate(2026, 12, 7)->setTime(9, 40));
});

function createAttendanceStaff(array $permissions, array $attributes = []): User
{
    $role = Role::create([
        'name' => fake()->unique()->word(),
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);

    return User::create(array_merge([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'role_id' => $role->id,
        'status' => true,
        'view_permission' => 'individual',
    ], $attributes));
}

it('records a single late check-in and short shift for the signed-in employee', function () {
    $staff = createAttendanceStaff(['attendance', 'attendance.my']);
    $this->mock(MetaLeadRouter::class)->shouldReceive('assignQueuedLeads')->once()->andReturn(0);

    $this->actingAs($staff, 'user')->get(route('attendance.index'))
        ->assertOk()->assertSeeText('Check In');

    $this->post(route('attendance.check-in'))->assertSessionHas('success');
    $this->post(route('attendance.check-in'))->assertSessionHas('error');

    $record = Attendance::sole();
    expect($record->user_id)->toBe($staff->id)
        ->and($record->status)->toBe('late');

    $this->get(route('attendance.index'))->assertOk()->assertSeeText('Check Out');
    $this->travel(3)->hours();

    $this->post(route('attendance.check-out'))->assertSessionHas('success');
    $this->post(route('attendance.check-out'))->assertSessionHas('error');

    expect($record->refresh()->status)->toBe('half_day')
        ->and($record->check_out_time)->not->toBeNull();
});

it('blocks holiday check-in and displays a recorded absence with no check-in time', function () {
    $staff = createAttendanceStaff(['attendance', 'attendance.my']);
    CompanyHoliday::create(['date' => '2025-12-07', 'title' => 'Company holiday', 'is_recurring_yearly' => true]);

    $this->actingAs($staff, 'user')->get(route('attendance.index'))
        ->assertOk()->assertDontSee(route('attendance.check-in'));
    $this->post(route('attendance.check-in'))->assertSessionHas('error');
    expect(Attendance::count())->toBe(0);

    Attendance::create(['user_id' => $staff->id, 'date' => now(), 'status' => 'absent']);
    $this->get(route('attendance.index'))->assertOk()->assertSeeText('Absent')->assertDontSee(route('attendance.check-out'));
    $this->post(route('attendance.check-out'))->assertSessionHas('error');
});

it('shows review actions only to authorized reviewers and requires a reason for corrections', function () {
    $admin = getDefaultAdmin();
    $reviewer = createAttendanceStaff(['attendance', 'attendance.approvals']);
    $record = Attendance::create(['user_id' => $reviewer->id, 'date' => now(), 'status' => 'absent']);
    $gridRequest = ['X-Requested-With' => 'XMLHttpRequest'];

    $this->actingAs($reviewer, 'user')->get(route('admin.attendance.approvals.index'))->assertOk();
    $this->getJson(route('admin.attendance.approvals.index'), $gridRequest)
        ->assertOk()->assertJsonCount(0, 'records.0.actions');
    $this->postJson(route('admin.attendance.approvals.override', $record->id), ['status' => 'present'])
        ->assertUnauthorized();

    $this->actingAs($admin, 'user')->getJson(route('admin.attendance.approvals.index'), $gridRequest)
        ->assertOk()->assertJsonPath('records.0.actions.2.index', 'override');
    $this->postJson(route('admin.attendance.approvals.override', $record->id), ['status' => 'present'])
        ->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson(route('admin.attendance.approvals.override', $record->id), ['status' => 'present', 'reason' => 'Verified manually'])
        ->assertOk();

    expect($record->refresh()->approval_status)->toBe('approved')
        ->and($record->status)->toBe('present')
        ->and($record->approval_reason)->toBe('Verified manually');
});

it('updates recurring holidays and validates the monthly report period', function () {
    $this->actingAs(getDefaultAdmin(), 'user');
    $this->get(route('admin.attendance.holidays.index'))->assertOk();

    $this->postJson(route('admin.attendance.holidays.store'), [
        'date' => '2026-12-25', 'title' => 'Winter break', 'is_recurring_yearly' => '1',
    ])->assertOk();

    $holiday = CompanyHoliday::sole();
    $this->getJson(route('admin.attendance.holidays.edit', $holiday->id))
        ->assertOk()->assertJsonPath('data.is_recurring_yearly', true);
    $this->putJson(route('admin.attendance.holidays.update', $holiday->id), [
        'date' => '2026-12-25', 'title' => 'Winter break', 'is_recurring_yearly' => '0',
    ])->assertOk();
    expect($holiday->refresh()->is_recurring_yearly)->toBeFalse();

    $this->get(route('admin.attendance.reports.index', ['year' => 2026, 'month' => 12]))->assertOk();
    $this->getJson(route('admin.attendance.reports.export', ['year' => 2026, 'month' => 13]))
        ->assertUnprocessable()->assertJsonValidationErrors('month');
    $this->get(route('admin.attendance.reports.export', ['year' => 2026, 'month' => 12]))
        ->assertDownload('attendance-report-2026-12.xlsx');
});

it('honors the saved reminder time and only notifies active employees who have not checked in', function () {
    $admin = getDefaultAdmin();
    $active = createAttendanceStaff(['attendance.my']);
    $inactive = createAttendanceStaff(['attendance.my'], ['status' => false]);
    Attendance::create(['user_id' => $admin->id, 'date' => now(), 'status' => 'present']);

    $this->actingAs($admin, 'user')->get(route('admin.attendance.settings.edit'))->assertOk();
    $this->put(route('admin.attendance.settings.update'), [
        'late_cutoff_time' => '09:00', 'reminder_notification_time' => '10:15',
    ])->assertSessionHas('success');

    expect(AttendanceSetting::get('late_cutoff_time'))->toBe('09:00:00');

    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'attendance:send-reminders'));

    expect($event->filtersPass(app()))->toBeFalse();
    $this->travelTo(now()->setTime(10, 15));
    expect($event->filtersPass(app()))->toBeTrue();

    Mail::fake();
    $this->artisan('attendance:send-reminders')->assertSuccessful();
    $this->assertDatabaseHas('notifications', ['user_id' => $active->id, 'entity_type' => 'attendance']);
    $this->assertDatabaseMissing('notifications', ['user_id' => $inactive->id, 'entity_type' => 'attendance']);
    $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id, 'entity_type' => 'attendance']);
});

it('preserves legacy reminders so Krayin can create its own notification table', function () {
    Schema::rename('notifications', 'existing_krayin_notifications');
    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('notifiable_type');
    });

    $id = 'c7916d57-5e48-4b87-8af8-907eedf99d95';
    DB::table('notifications')->insert(['id' => $id, 'notifiable_type' => User::class]);

    $migration = require base_path('packages/Webkul/Attendance/src/Database/Migrations/2026_10_14_115959_preserve_legacy_attendance_notifications.php');
    $migration->up();

    expect(Schema::hasTable('notifications'))->toBeFalse();
    $this->assertDatabaseHas('legacy_attendance_notifications', ['id' => $id, 'notifiable_type' => User::class]);
});
