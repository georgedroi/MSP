<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use MSP\AdminTheme\Support\RoleSwitches;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Notification::fake();
});

/**
 * Switches the studio admin theme on for this test.
 */
function mspTeamStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

/**
 * The seeded staff role with the given name.
 */
function mspTeamRole(string $name): Role
{
    app(MspStaffRolesSeeder::class)->run();

    return Role::query()->where('name', $name)->firstOrFail();
}

/**
 * The permission keys a role form would send as rendered, skipping disabled fieldsets.
 */
function mspSentPermissions(string $html): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML($html);

    $xpath = new DOMXPath($dom);
    $keys = [];

    foreach ($xpath->query('//form[@data-msp-role-form]//input[@name="permissions[]"]') as $input) {
        if ($xpath->query('ancestor::fieldset[@disabled]', $input)->length === 0) {
            $keys[] = $input->getAttribute('value');
        }
    }

    return array_values(array_unique($keys));
}

it('keeps team and roles to the studio theme', function () {
    $this->loginAsAdmin();

    get(route('admin.msp_studio.team'))->assertNotFound();
    get(route('admin.msp_studio.roles'))->assertNotFound();
});

it('maps the seeded staff roles exactly onto the switches', function () {
    $packing = RoleSwitches::forPermissions(MspStaffRolesSeeder::ORDERS_AND_PACKING);
    $manager = RoleSwitches::forPermissions(mspTeamRole('Manager')->permissions);

    expect(array_keys(array_filter($packing, fn ($switch) => $switch['on'])))->toBe(['orders', 'shipping', 'returns', 'sales-figures'])
        ->and(array_filter($packing, fn ($switch) => $switch['partly']))->toBe([])
        ->and(array_keys(array_filter($manager, fn ($switch) => $switch['on'])))->toBe(['orders', 'shipping', 'returns', 'sales-figures', 'order-changes', 'refunds', 'promotions'])
        ->and(array_filter($manager, fn ($switch) => $switch['partly']))->toBe([])
        ->and(RoleSwitches::outside(MspStaffRolesSeeder::ORDERS_AND_PACKING))->toBe([]);

    foreach (RoleSwitches::GROUPS as $keys) {
        expect(array_diff($keys, array_column(config('acl'), 'key')))->toBe([]);
    }
});

it('lists the team and invites a new member who sets their own password', function () {
    mspTeamStudio();
    $this->loginAsAdmin();

    $packing = mspTeamRole('Orders & packing');
    $other = Admin::factory()->create(['name' => 'Siti Packer', 'role_id' => $packing->id]);

    $html = get(route('admin.msp_studio.team'))->assertOk()->getContent();

    expect($html)->toContain('data-member="'.$other->id.'"')
        ->toContain('action="'.route('admin.msp_studio.team.update', $other->id).'"')
        ->toContain('action="'.route('admin.msp_studio.team.invite', $other->id).'"')
        ->toContain('data-msp-invite')
        ->toContain('href="'.route('admin.settings.users.index').'" data-full-page')
        ->toContain('Orders &amp; packing');

    $this->from(route('admin.msp_studio.team'))
        ->post(route('admin.msp_studio.team.store'), ['name' => 'New Packer', 'email' => 'new.packer@example.test', 'role_id' => $packing->id])
        ->assertRedirect(route('admin.msp_studio.team'))
        ->assertSessionHas('success');

    $member = Admin::query()->where('email', 'new.packer@example.test')->firstOrFail();

    expect($member->role_id)->toBe($packing->id)
        ->and((int) $member->status)->toBe(1)
        ->and(DB::table('admin_password_resets')->where('email', 'new.packer@example.test')->exists())->toBeTrue();

    $this->from(route('admin.msp_studio.team'))
        ->post(route('admin.msp_studio.team.store'), ['name' => 'Again', 'email' => 'new.packer@example.test', 'role_id' => $packing->id])
        ->assertSessionHasErrors('email');
});

it('changes only a member role and active switch, keeping their photo', function () {
    mspTeamStudio();
    $this->loginAsAdmin();

    $member = Admin::factory()->create(['role_id' => mspTeamRole('Orders & packing')->id, 'status' => 1, 'image' => 'admins/photo.png']);
    $manager = mspTeamRole('Manager');

    expect(get(route('admin.msp_studio.team'))->getContent())->toContain('action="'.route('admin.msp_studio.team.update', $member->id).'"');

    $this->from(route('admin.msp_studio.team'))
        ->put(route('admin.msp_studio.team.update', $member->id), ['role_id' => $manager->id, 'status' => 0])
        ->assertRedirect(route('admin.msp_studio.team'))
        ->assertSessionHas('success');

    expect($member->fresh()->role_id)->toBe($manager->id)
        ->and((int) $member->fresh()->status)->toBe(0)
        ->and($member->fresh()->image)->toBe('admins/photo.png');
});

it('refuses changing your own role or switching yourself off', function () {
    mspTeamStudio();

    $admin = $this->loginAsAdmin();

    $html = get(route('admin.msp_studio.team'))->getContent();

    expect($html)->not->toContain('action="'.route('admin.msp_studio.team.update', $admin->id).'"');

    $this->from(route('admin.msp_studio.team'))
        ->put(route('admin.msp_studio.team.update', $admin->id), ['role_id' => mspTeamRole('Orders & packing')->id, 'status' => 0])
        ->assertSessionHas('warning');

    expect($admin->fresh()->role_id)->toBe($admin->role_id)
        ->and((int) $admin->fresh()->status)->toBe(1);
});

it('does not let a team manager without full access add a super admin', function () {
    mspTeamStudio();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['settings', 'settings.users', 'settings.users.create']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $super = mspTeamRole('Super Admin');

    expect(get(route('admin.msp_studio.team'))->assertOk()->getContent())->not->toContain('value="'.$super->id.'" required');

    $this->from(route('admin.msp_studio.team'))
        ->post(route('admin.msp_studio.team.store'), ['name' => 'Sneaky', 'email' => 'sneaky@example.test', 'role_id' => $super->id])
        ->assertSessionHasErrors('role_id');

    expect(Admin::query()->where('email', 'sneaky@example.test')->exists())->toBeFalse();
});

it('refuses the team and roles pages without their permissions', function () {
    mspTeamStudio();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.msp_studio.team'))->assertUnauthorized();
    get(route('admin.msp_studio.roles'))->assertUnauthorized();
    post(route('admin.msp_studio.team.store'), [])->assertUnauthorized();
});

it('shows roles as switches, locks the full-access role and saves a switched-on group', function () {
    mspTeamStudio();
    $this->loginAsAdmin();

    $packing = mspTeamRole('Orders & packing');
    $super = mspTeamRole('Super Admin');

    $packing->update(['permissions' => array_merge($packing->permissions, ['catalog.products.delete'])]);

    expect(get(route('admin.msp_studio.roles', ['role' => $super->id]))->assertOk()->getContent())
        ->toContain('data-role-all')
        ->not->toContain('data-switch="orders"');

    $html = get(route('admin.msp_studio.roles', ['role' => $packing->id]))->assertOk()->getContent();

    expect($html)->toContain('data-switch="orders" data-state="on"')
        ->toContain('data-switch="products" data-state="off"')
        ->toContain('data-switch="refunds" data-state="off"')
        ->toContain('action="'.route('admin.settings.roles.update', $packing->id).'"');

    $sent = mspSentPermissions($html);

    expect(array_diff($packing->fresh()->permissions, $sent))->toBe([]);

    $this->put(route('admin.settings.roles.update', $packing->id), [
        'name' => $packing->name,
        'description' => $packing->description,
        'permission_type' => 'custom',
        'permissions' => array_merge($sent, RoleSwitches::GROUPS['products']),
    ])->assertRedirect();

    $saved = $packing->fresh()->permissions;

    expect(array_diff(RoleSwitches::GROUPS['products'], $saved))->toBe([])
        ->and($saved)->toContain('catalog.products.delete')
        ->and($saved)->toContain('sales.to_ship');
});

it('restyles the sign-in page in the studio theme with remember me', function () {
    expect(get(route('admin.session.create'))->assertOk()->getContent())->not->toContain('data-msp-studio-login');

    mspTeamStudio();

    $html = get(route('admin.session.create'))->assertOk()->getContent();

    expect($html)->toContain('data-msp-studio-login')
        ->toContain('action="'.route('admin.session.store').'"')
        ->toContain('name="remember"')
        ->toContain('href="'.route('admin.forget_password.create').'"');

    $admin = Admin::factory()->create(['password' => bcrypt('secret-pass-1'), 'status' => 1]);

    post(route('admin.session.store'), ['email' => $admin->email, 'password' => 'secret-pass-1', 'remember' => 1])->assertRedirect();

    $this->assertAuthenticatedAs($admin, 'admin');
});
