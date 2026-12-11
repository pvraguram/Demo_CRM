<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\CompanyHoliday;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Pipeline;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Models\MetaAdLead;
use Webkul\MetaAds\Services\MetaLeadProcessor;
use Webkul\MetaAds\Services\MetaLeadRouter;
use Webkul\User\Models\Group;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function createMetaAdsAccount(array $overrides = []): MetaAdAccount
{
    $admin = getDefaultAdmin();

    return MetaAdAccount::create(array_merge([
        'name' => 'Demo Meta Page',
        'page_id' => '999888777'.random_int(10, 99),
        'page_name' => 'Demo Brand Page',
        'app_id' => '1234567890',
        'app_secret' => 'test-app-secret',
        'access_token' => 'test-system-user-token',
        'verify_token' => 'verify-secret-123',
        'is_active' => true,
        'user_id' => $admin->id,
    ], $overrides));
}

function createMetaAdsForm(MetaAdAccount $account, array $overrides = []): MetaAdForm
{
    $pipeline = Pipeline::query()->with('stages')->firstOrFail();

    return MetaAdForm::create(array_merge([
        'meta_ad_account_id' => $account->id,
        'meta_form_id' => 'form_'.uniqid(),
        'name' => 'Summer Demo Lead Form',
        'status' => 'ACTIVE',
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages->sortBy('sort_order')->first()->id,
        'assignment_start_time' => '09:30:00',
        'assignment_end_time' => '19:00:00',
        'is_active' => true,
    ], $overrides));
}

function createSalesRep(string $name, Group $group): User
{
    $role = Role::firstOrCreate(
        ['name' => 'Meta Sales Rep'],
        ['description' => 'Sales rep role', 'permission_type' => 'all']
    );

    $user = User::create([
        'name' => $name,
        'email' => uniqid('rep_', true).'@demo.invalid',
        'password' => bcrypt('password'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'individual',
    ]);

    $group->users()->attach($user->id);

    return $user;
}

it('verifies Meta webhook challenge with valid token and rejects invalid token', function () {
    $account = createMetaAdsAccount(['verify_token' => 'meta-verify-ok']);

    test()->get('/api/webhooks/meta-ads?hub.mode=subscribe&hub.verify_token=meta-verify-ok&hub.challenge=CHALLENGE_99')
        ->assertOk()
        ->assertSeeText('CHALLENGE_99');

    test()->get('/api/webhooks/meta-ads?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=CHALLENGE_99')
        ->assertForbidden();
});

it('rejects unsigned webhook payloads and ingests signed leadgen webhook payloads without duplicate leads', function () {
    $account = createMetaAdsAccount([
        'page_id' => '1122334455',
        'app_secret' => 'super-secret-key',
    ]);

    $form = createMetaAdsForm($account, [
        'meta_form_id' => '777666555',
        'field_mapping' => [
            'city_custom' => 'leads.description',
        ],
    ]);

    $group = Group::create(['name' => 'Meta Rep Group '.uniqid(), 'description' => 'Test']);
    $rep = createSalesRep('Active Meta Rep', $group);
    $form->update(['routing_group_id' => $group->id]);

    $daytime = Carbon::create(2026, 12, 11, 11, 0, 0, config('app.timezone'));
    Carbon::setTestNow($daytime);

    try {
        Attendance::create([
            'user_id' => $rep->id,
            'date' => $daytime->toDateString(),
            'check_in_time' => $daytime->copy()->setTime(9, 15),
            'status' => 'present',
            'is_late' => false,
            'approval_status' => 'pending',
        ]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'id' => 'leadgen_abc_101',
                'created_time' => '2026-12-11T05:30:00+0000',
                'ad_id' => 'ad_100',
                'adset_id' => 'adset_200',
                'campaign_id' => 'camp_300',
                'form_id' => '777666555',
                'field_data' => [
                    ['name' => 'full_name', 'values' => ['Asha Nair']],
                    ['name' => 'email', 'values' => ['asha.nair@example.invalid']],
                    ['name' => 'phone_number', 'values' => ['+919876543210']],
                    ['name' => 'city_custom', 'values' => ['Looking for Bengaluru demo']],
                ],
            ], 200),
        ]);

        $webhookBody = json_encode([
            'object' => 'page',
            'entry' => [[
                'id' => '1122334455',
                'changes' => [[
                    'field' => 'leadgen',
                    'value' => [
                        'leadgen_id' => 'leadgen_abc_101',
                        'form_id' => '777666555',
                        'page_id' => '1122334455',
                        'ad_id' => 'ad_100',
                    ],
                ]],
            ]],
        ]);

        test()->postJson('/api/webhooks/meta-ads', json_decode($webhookBody, true), [
            'X-Hub-Signature-256' => 'sha256=invalid',
        ])->assertForbidden();

        $signature = 'sha256='.hash_hmac('sha256', $webhookBody, 'super-secret-key');

        test()->call('POST', '/api/webhooks/meta-ads', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], $webhookBody)->assertOk()->assertJson(['status' => 'ok', 'dispatched' => 1]);

        // Re-deliver same webhook to verify idempotency
        test()->call('POST', '/api/webhooks/meta-ads', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], $webhookBody)->assertOk();

        expect(MetaAdLead::where('meta_leadgen_id', 'leadgen_abc_101')->count())->toBe(1);

        $adLead = MetaAdLead::where('meta_leadgen_id', 'leadgen_abc_101')->firstOrFail();

        expect($adLead->status)->toBe('synced')
            ->and($adLead->assignment_status)->toBe('assigned')
            ->and($adLead->assigned_user_id)->toBe($rep->id)
            ->and($adLead->lead->user_id)->toBe($rep->id)
            ->and($adLead->lead->source->name)->toBe('Meta Ads')
            ->and($adLead->person->name)->toBe('Asha Nair');
    } finally {
        Carbon::setTestNow();
    }
});

it('queues overnight leads and distributes them evenly via round-robin across checked-in daytime reps while skipping offline/absent reps', function () {
    $account = createMetaAdsAccount();
    $group = Group::create(['name' => 'Daytime Team '.uniqid(), 'description' => 'Test']);

    $rep1 = createSalesRep('Rep One', $group);
    $rep2 = createSalesRep('Rep Two', $group);
    $absentRep = createSalesRep('Absent Rep', $group);
    $checkedOutRep = createSalesRep('Checked Out Rep', $group);

    $form = createMetaAdsForm($account, [
        'routing_group_id' => $group->id,
        'assignment_start_time' => '09:30:00',
        'assignment_end_time' => '19:00:00',
    ]);

    $processor = app(MetaLeadProcessor::class);
    $router = app(MetaLeadRouter::class);

    // Late night arrivals (23:15 and 23:45)
    $nightTime1 = Carbon::create(2026, 12, 11, 23, 15, 0, config('app.timezone'));
    $nightTime2 = Carbon::create(2026, 12, 11, 23, 45, 0, config('app.timezone'));

    $nightLead1 = $processor->processPayload($account, [
        'id' => 'night_lead_1',
        'form_id' => $form->meta_form_id,
        'field_data' => [
            ['name' => 'full_name', 'values' => ['Night Prospect One']],
            ['name' => 'email', 'values' => ['night1@example.invalid']],
        ],
    ], $form, $nightTime1);

    $nightLead2 = $processor->processPayload($account, [
        'id' => 'night_lead_2',
        'form_id' => $form->meta_form_id,
        'field_data' => [
            ['name' => 'full_name', 'values' => ['Night Prospect Two']],
            ['name' => 'email', 'values' => ['night2@example.invalid']],
        ],
    ], $form, $nightTime2);

    $nightLead3 = $processor->processPayload($account, [
        'id' => 'night_lead_3',
        'form_id' => $form->meta_form_id,
        'field_data' => [
            ['name' => 'full_name', 'values' => ['Night Prospect Three']],
            ['name' => 'email', 'values' => ['night3@example.invalid']],
        ],
    ], $form, $nightTime2);

    expect($nightLead1->assignment_status)->toBe('queued')
        ->and($nightLead1->lead->user_id)->toBeNull()
        ->and($nightLead2->assignment_status)->toBe('queued')
        ->and($nightLead3->assignment_status)->toBe('queued');

    // Morning shift (10:00 next day): Rep 1 & Rep 2 checked in, Absent Rep marked absent, Checked Out Rep checked out
    $morning = Carbon::create(2026, 12, 12, 10, 0, 0, config('app.timezone'));

    // Ensure test date isn't a holiday
    CompanyHoliday::whereDate('date', $morning->toDateString())->delete();

    Attendance::create([
        'user_id' => $rep1->id,
        'date' => $morning->toDateString(),
        'check_in_time' => $morning->copy()->setTime(9, 20),
        'status' => 'present',
        'is_late' => false,
        'approval_status' => 'pending',
    ]);

    Attendance::create([
        'user_id' => $rep2->id,
        'date' => $morning->toDateString(),
        'check_in_time' => $morning->copy()->setTime(9, 25),
        'status' => 'present',
        'is_late' => false,
        'approval_status' => 'pending',
    ]);

    Attendance::create([
        'user_id' => $absentRep->id,
        'date' => $morning->toDateString(),
        'check_in_time' => null,
        'status' => 'absent',
        'is_late' => false,
        'approval_status' => 'pending',
    ]);

    Attendance::create([
        'user_id' => $checkedOutRep->id,
        'date' => $morning->toDateString(),
        'check_in_time' => $morning->copy()->setTime(8, 30),
        'check_out_time' => $morning->copy()->setTime(9, 50),
        'status' => 'half_day',
        'is_late' => false,
        'approval_status' => 'pending',
    ]);

    $assigned = $router->assignQueuedLeads($form, $morning);

    expect($assigned)->toBe(3);

    $nightLead1->refresh();
    $nightLead2->refresh();
    $nightLead3->refresh();

    expect($nightLead1->assignment_status)->toBe('assigned')
        ->and($nightLead1->assigned_user_id)->toBe($rep1->id)
        ->and($nightLead1->lead->user_id)->toBe($rep1->id)
        ->and($nightLead2->assigned_user_id)->toBe($rep2->id)
        ->and($nightLead2->lead->user_id)->toBe($rep2->id)
        ->and($nightLead3->assigned_user_id)->toBe($rep1->id)
        ->and($nightLead3->lead->user_id)->toBe($rep1->id);
});

it('deduplicates contacts by email across repeat Meta lead submissions', function () {
    $account = createMetaAdsAccount();
    $form = createMetaAdsForm($account);
    $processor = app(MetaLeadProcessor::class);

    $night = Carbon::create(2026, 12, 11, 22, 0, 0, config('app.timezone'));

    $first = $processor->processPayload($account, [
        'id' => 'dup_lead_1',
        'form_id' => $form->meta_form_id,
        'field_data' => [
            ['name' => 'full_name', 'values' => ['Repeat Contact']],
            ['name' => 'email', 'values' => ['Repeat.User@example.invalid']],
        ],
    ], $form, $night);

    $second = $processor->processPayload($account, [
        'id' => 'dup_lead_2',
        'form_id' => $form->meta_form_id,
        'field_data' => [
            ['name' => 'full_name', 'values' => ['Repeat Contact']],
            ['name' => 'email', 'values' => ['repeat.user@example.invalid']],
        ],
    ], $form, $night);

    expect($second->person_id)->toBe($first->person_id)
        ->and($second->lead_id)->not->toBe($first->lead_id)
        ->and(Person::whereKey($first->person_id)->count())->toBe(1);
});

it('enforces ACL on Meta Ads admin routes and allows authorized admin management', function () {
    $admin = getDefaultAdmin();

    $restrictedRole = Role::create([
        'name' => 'No Meta Role '.uniqid(),
        'description' => 'No Meta permissions',
        'permission_type' => 'custom',
        'permissions' => ['dashboard'],
    ]);

    $restrictedUser = User::create([
        'name' => 'Restricted User',
        'email' => uniqid('restricted_', true).'@demo.invalid',
        'password' => bcrypt('password'),
        'status' => 1,
        'role_id' => $restrictedRole->id,
        'view_permission' => 'individual',
    ]);

    test()->actingAs($restrictedUser, 'user')
        ->get(route('admin.settings.meta_ads.index'))
        ->assertUnauthorized();

    test()->actingAs($admin, 'user')
        ->get(route('admin.settings.meta_ads.index'))
        ->assertOk()
        ->assertSee('Meta Ads Lead Capture', false);
});
