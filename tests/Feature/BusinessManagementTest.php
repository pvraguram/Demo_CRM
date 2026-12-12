<?php

use Illuminate\Support\Facades\DB;
use Webkul\Business\Models\Business;
use Webkul\Business\Models\BusinessLead;
use Webkul\Installer\Http\Middleware\CanInstall;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

beforeEach(function () {
    config([
        'database.default' => 'business_test',
        'database.connections.business_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    $this->artisan('migrate', [
        '--path' => [
            'packages/Webkul/User/src/Database/Migrations',
            'packages/Webkul/Attribute/src/Database/Migrations',
            'packages/Webkul/Core/src/Database/Migrations/2021_03_12_060658_create_core_config_table.php',
            'packages/Webkul/Admin/src/Database/Migrations/2021_06_07_162808_add_lead_view_permission_column_in_users_table.php',
            'packages/Webkul/Business/src/Database/Migrations',
        ],
    ])->assertSuccessful();

    $this->withoutMiddleware(CanInstall::class);
});

it('lets an administrator manage any number of businesses and retain staff when archiving', function () {
    $admin = getDefaultAdmin();

    $this->actingAs($admin, 'user')
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee(route('admin.settings.businesses.index'));

    foreach (['Retail', 'Services', 'Wholesale'] as $name) {
        $this->post(route('admin.settings.businesses.store'), ['name' => $name])
            ->assertRedirect(route('admin.settings.businesses.edit', Business::whereName($name)->firstOrFail()->id));
    }

    $retail = Business::whereName('Retail')->firstOrFail();
    $services = Business::whereName('Services')->firstOrFail();

    foreach ([$retail, $services] as $business) {
        $this->put(route('admin.settings.businesses.update', $business->id), [
            'name' => $business->name.' India',
            'membership_form' => '1',
            'user_ids' => [$admin->id],
        ])->assertRedirect(route('admin.settings.businesses.index'));
    }

    $this->get(route('admin.settings.businesses.edit', $retail->id))
        ->assertOk()
        ->assertSeeText($admin->email)
        ->assertSee('Retail India');

    $this->get(route('admin.settings.businesses.index'))
        ->assertOk()
        ->assertSeeText('Retail India')
        ->assertSeeText('Services India')
        ->assertSeeText('Wholesale');

    $this->post(route('admin.settings.businesses.archive', $retail->id))->assertRedirect();
    expect($retail->fresh()->archived_at)->not->toBeNull();
    expect($retail->users()->count())->toBe(1);

    $this->post(route('admin.settings.businesses.restore', $retail->id))->assertRedirect();
    expect($retail->fresh()->archived_at)->toBeNull();

    $this->put(route('admin.settings.businesses.update', $retail->id), [
        'name' => 'Retail India',
        'membership_form' => '1',
    ])->assertRedirect();
    expect($retail->users()->count())->toBe(0);
    expect($services->users()->count())->toBe(1);
});

it('rejects invalid or incomplete staff assignments without changing the business', function () {
    $admin = getDefaultAdmin();
    $business = Business::create(['name' => 'Services']);
    $business->users()->attach($admin->id);

    $this->actingAs($admin, 'user')
        ->putJson(route('admin.settings.businesses.update', $business->id), [
            'name' => 'Wholesale',
            'membership_form' => '1',
            'user_ids' => [999],
        ])->assertUnprocessable()->assertJsonValidationErrors('user_ids.0');

    $this->putJson(route('admin.settings.businesses.update', $business->id), [
        'name' => 'Wholesale',
    ])->assertUnprocessable()->assertJsonValidationErrors('membership_form');

    expect($business->fresh()->name)->toBe('Services');
    expect(DB::table('business_users')->where('business_id', $business->id)->count())->toBe(1);
});

it('requires the business management permission for reads and writes', function () {
    $role = Role::create([
        'name' => 'Sales staff',
        'permission_type' => 'custom',
        'permissions' => ['dashboard'],
    ]);
    $staff = User::create([
        'name' => 'Sales staff',
        'email' => 'sales@example.test',
        'role_id' => $role->id,
        'status' => true,
        'view_permission' => 'individual',
    ]);
    $business = Business::create(['name' => 'Retail']);

    $this->get(route('admin.settings.businesses.index'))
        ->assertRedirect(route('admin.session.create'));

    $this->actingAs($staff, 'user');
    $this->get(route('admin.settings.businesses.index'))->assertUnauthorized();
    $this->post(route('admin.settings.businesses.store'), ['name' => 'Unauthorized'])->assertUnauthorized();
    $this->get(route('admin.settings.businesses.edit', $business->id))->assertUnauthorized();
    $this->put(route('admin.settings.businesses.update', $business->id), ['name' => 'Unauthorized'])->assertUnauthorized();
    $this->post(route('admin.settings.businesses.archive', $business->id))->assertUnauthorized();
    $this->post(route('admin.settings.businesses.restore', $business->id))->assertUnauthorized();

    $role->update(['permissions' => ['settings', 'settings.user', 'settings.user.businesses']]);
    $staff->unsetRelation('role');

    $this->get(route('admin.settings.businesses.index'))->assertOk();
});

it('sets up a company and its first business without duplicating either', function () {
    $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.company.edit'))->assertOk()->assertSeeText('First business name');

    $data = ['name' => 'Sample Company', 'timezone' => 'Asia/Kolkata', 'first_business' => 'Retail'];
    $this->put(route('admin.settings.company.update'), $data)->assertRedirect(route('admin.business_workspace.index'));
    $this->put(route('admin.settings.company.update'), $data)->assertRedirect(route('admin.business_workspace.index'));

    $this->assertDatabaseHas('company_profiles', ['id' => 1, 'name' => 'Sample Company', 'timezone' => 'Asia/Kolkata']);
    expect(Business::count())->toBe(1);
    $this->get(route('admin.business_workspace.index'))->assertOk()->assertSeeText('Sample Company')->assertSeeText('Retail');
});

it('scopes the business switcher, lead board, searches and writes to each staff membership', function () {
    $admin = getDefaultAdmin();
    $role = Role::create([
        'name' => 'Workspace staff',
        'permission_type' => 'custom',
        'permissions' => ['business_workspace'],
    ]);
    $staff = collect(['west', 'east'])->map(fn ($name) => User::create([
        'name' => $name,
        'email' => $name.'@example.test',
        'role_id' => $role->id,
        'status' => true,
        'view_permission' => 'global',
    ]));
    $west = Business::create(['name' => 'West Business']);
    $east = Business::create(['name' => 'East Business']);
    $west->users()->attach($staff[0]);
    $east->users()->attach($staff[1]);

    $this->actingAs($staff[1], 'user')->post(route('admin.business_workspace.leads.store', $east->id), [
        'title' => 'East inquiry',
        'stage' => 'new',
    ])->assertRedirect();
    $eastLead = BusinessLead::where('business_id', $east->id)->sole();

    $this->actingAs($staff[0], 'user')->get(route('admin.business_workspace.index'))
        ->assertOk()->assertSeeText('West Business')->assertDontSeeText('East Business');
    $this->get(route('admin.business_workspace.board', $east->id))->assertNotFound();
    $this->get(route('admin.business_workspace.leads.show', [$east->id, $eastLead->id]))->assertNotFound();
    $this->get(route('admin.business_workspace.leads.show', [$west->id, $eastLead->id]))->assertNotFound();
    $this->put(route('admin.business_workspace.leads.update', [$west->id, $eastLead->id]), [
        'title' => 'Edited',
        'stage' => 'lost',
    ])->assertNotFound();
    $this->post(route('admin.business_workspace.leads.store', $east->id), [
        'title' => 'Wrong business',
        'stage' => 'new',
    ])->assertNotFound();

    $this->post(route('admin.business_workspace.leads.store', $west->id), [
        'title' => 'West inquiry',
        'stage' => 'new',
        'business_id' => $east->id,
        'user_id' => $staff[1]->id,
    ])->assertRedirect();
    $westLead = BusinessLead::where('business_id', $west->id)->sole();
    expect($westLead->user_id)->toBe($staff[0]->id);

    $this->put(route('admin.business_workspace.leads.update', [$west->id, $westLead->id]), [
        'title' => 'West inquiry',
        'stage' => 'contacted',
        'notes' => 'Call tomorrow',
    ])->assertRedirect(route('admin.business_workspace.leads.show', [$west->id, $westLead->id]));
    $this->assertDatabaseHas('business_leads', ['id' => $westLead->id, 'stage' => 'contacted', 'notes' => 'Call tomorrow']);
    $this->get(route('admin.business_workspace.board', [$west->id, 'q' => 'inquiry']))
        ->assertOk()->assertSeeText('West inquiry')->assertDontSeeText('East inquiry');
    $this->get(route('admin.business_workspace.board', [$west->id, 'q' => 'East inquiry']))
        ->assertOk()->assertDontSeeText('East inquiry')->assertDontSeeText('West inquiry');

    $this->actingAs($admin, 'user')->get(route('admin.business_workspace.index'))
        ->assertOk()->assertSeeText('West Business')->assertSeeText('East Business');
    $this->get(route('admin.business_workspace.leads.show', [$east->id, $eastLead->id]))
        ->assertOk()->assertSee('East inquiry');
    $this->get(route('admin.business_workspace.leads.show', [$west->id, $westLead->id]))
        ->assertOk()->assertSee('Call tomorrow');

    $this->post(route('admin.settings.businesses.archive', $west->id))->assertRedirect();
    $this->get(route('admin.business_workspace.board', $west->id))->assertNotFound();
    $this->post(route('admin.settings.businesses.restore', $west->id))->assertRedirect();
    $this->get(route('admin.business_workspace.board', $west->id))->assertOk()->assertSeeText('West inquiry');

    $this->actingAs($staff[0], 'user');
    $west->users()->detach($staff[0]);
    $this->get(route('admin.business_workspace.board', $west->id))->assertNotFound();
});
